/**
 * Onboarding wizard script.
 *
 * @package Arvo_GEO
 */
(function() {
	'use strict';

	var currentStep = 1;
	var selectedCategory = '';
	var selectedMode = 'simple';

	// Data injected from PHP via wp_localize_script.
	var presets      = wpgeoOnboarding.presets;
	var presetLabels = wpgeoOnboarding.presetLabels;
	var ajaxUrl      = wpgeoOnboarding.ajax_url;
	var nonce        = wpgeoOnboarding.nonce;
	var i18n         = wpgeoOnboarding.i18n;

	function showPresetSummary() {
		var summary = document.getElementById( 'wpgeo-preset-summary' );
		var title   = document.getElementById( 'wpgeo-preset-title' );
		var list    = document.getElementById( 'wpgeo-preset-list' );

		if ( 'simple' !== selectedMode || ! selectedCategory || ! presets[selectedCategory] ) {
			summary.style.display = 'none';
			return;
		}

		var p = presets[selectedCategory];
		var items = [];

		// Entity type.
		items.push( presetLabels.site_entity_type.replace( '%s', p.site_entity_type ) );
		// llms.txt URLs.
		items.push( presetLabels.llms_txt_max_posts.replace( '%d', p.llms_txt_max_posts ) );
		// Access mode.
		if ( presetLabels.access_mode[p.access_mode] ) {
			items.push( presetLabels.access_mode[p.access_mode] );
		}
		// Auto robots.
		if ( p.auto_modify_robots && presetLabels.auto_modify_robots['1'] ) {
			items.push( presetLabels.auto_modify_robots['1'] );
		}
		// Content analysis off.
		if ( ! p.enable_content_analysis && presetLabels.enable_content_analysis['0'] ) {
			items.push( presetLabels.enable_content_analysis['0'] );
		}
		// Schema types.
		items.push( 'Schema: ' + p.schema_types.join( ', ' ) );

		title.textContent = i18n.settings_optimized;
		list.innerHTML = items.map( function( i ) { return '<li>' + i + '</li>'; } ).join( '' );
		summary.style.display = 'block';
	}

	// Category selection.
	document.querySelectorAll( '.wpgeo-cat-btn' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			document.querySelectorAll( '.wpgeo-cat-btn' ).forEach( function( b ) { b.classList.remove( 'selected' ); } );
			btn.classList.add( 'selected' );
			selectedCategory = btn.getAttribute( 'data-value' );
			document.querySelector( '.wpgeo-step[data-step="1"] .wpgeo-next' ).disabled = false;
		} );
	} );

	// Mode selection.
	document.querySelectorAll( '.wpgeo-mode-card' ).forEach( function( card ) {
		card.addEventListener( 'click', function() {
			document.querySelectorAll( '.wpgeo-mode-card' ).forEach( function( c ) { c.classList.remove( 'selected' ); } );
			card.classList.add( 'selected' );
			selectedMode = card.getAttribute( 'data-mode' );
			var panel = document.getElementById( 'wpgeo-expert-panel' );
			if ( 'expert' === selectedMode ) {
				panel.classList.add( 'visible' );
			} else {
				panel.classList.remove( 'visible' );
			}
			showPresetSummary();
		} );
	} );

	// Navigation.
	function goToStep( step ) {
		document.querySelectorAll( '.wpgeo-step' ).forEach( function( s ) { s.classList.remove( 'visible' ); } );
		document.querySelector( '.wpgeo-step[data-step="' + step + '"]' ).classList.add( 'visible' );
		document.querySelectorAll( '.wpgeo-progress-step' ).forEach( function( p ) {
			var s = parseInt( p.getAttribute( 'data-step' ) );
			p.classList.remove( 'active', 'done' );
			if ( s < step ) p.classList.add( 'done' );
			if ( s === step ) p.classList.add( 'active' );
		} );
		currentStep = step;
		window.scrollTo( 0, 0 );
	}

	document.querySelectorAll( '.wpgeo-next' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var next = parseInt( btn.getAttribute( 'data-next' ) );
			if ( 2 === next ) {
				goToStep( next );
				showPresetSummary();
			} else if ( 3 === next ) {
				goToStep( 3 );
			} else {
				goToStep( next );
			}
		} );
	} );

	// API key validation.
	var apiKeyInput = document.getElementById( 'wpgeo-api-key' );
	var apiFeedback = document.getElementById( 'wpgeo-api-key-feedback' );
	var apiKeyRegex = /^sk-or-v1-[a-f0-9]{64}$/;

	apiKeyInput.addEventListener( 'input', function() {
		var val = apiKeyInput.value.trim();
		if ( '' === val ) {
			apiFeedback.textContent = '';
			apiFeedback.className = '';
		} else if ( apiKeyRegex.test( val ) ) {
			apiFeedback.textContent = i18n.valid_key;
			apiFeedback.className = 'wpgeo-api-valid';
		} else {
			apiFeedback.textContent = i18n.invalid_key;
			apiFeedback.className = 'wpgeo-api-invalid';
		}
	} );

	// Skip API key — save settings without key.
	document.querySelector( '.wpgeo-skip-api' ).addEventListener( 'click', function() {
		saveData( { step: 'complete', mode: selectedMode, modules: getModules() }, function() {
			goToStep( 4 );
		} );
	} );

	// Save API key & continue.
	document.querySelector( '.wpgeo-save-api' ).addEventListener( 'click', function() {
		var key = apiKeyInput.value.trim();
		if ( ! key ) {
			apiFeedback.textContent = i18n.enter_key;
			apiFeedback.className = 'wpgeo-api-invalid';
			apiKeyInput.focus();
			return;
		}
		if ( ! apiKeyRegex.test( key ) ) {
			apiFeedback.textContent = i18n.invalid_key;
			apiFeedback.className = 'wpgeo-api-invalid';
			apiKeyInput.focus();
			return;
		}
		var payload = { step: 'complete', mode: selectedMode, modules: getModules(), api_key: key };
		saveData( payload, function() {
			goToStep( 4 );
		} );
	} );

	document.querySelectorAll( '.wpgeo-prev' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			goToStep( parseInt( btn.getAttribute( 'data-prev' ) ) );
		} );
	} );

	function getModules() {
		if ( 'simple' === selectedMode && presets[selectedCategory] ) {
			var p = presets[selectedCategory];
			return {
				tracker:  p.enable_tracker,
				schema:   p.enable_schema,
				meta:     p.enable_meta_tags,
				llms:     p.enable_llms_txt,
				analysis: p.enable_content_analysis,
				robots:   p.enable_robots_hints,
				// Extra preset settings.
				preset: selectedCategory
			};
		}
		if ( 'simple' === selectedMode ) {
			return { tracker: 1, schema: 1, meta: 1, llms: 1, analysis: 1, robots: 1 };
		}
		return {
			tracker:  document.querySelector( '[name="wpgeo_ob_tracker"]' ).checked ? 1 : 0,
			schema:   document.querySelector( '[name="wpgeo_ob_schema"]' ).checked ? 1 : 0,
			meta:     document.querySelector( '[name="wpgeo_ob_meta"]' ).checked ? 1 : 0,
			llms:     document.querySelector( '[name="wpgeo_ob_llms"]' ).checked ? 1 : 0,
			analysis: document.querySelector( '[name="wpgeo_ob_analysis"]' ).checked ? 1 : 0,
			robots:   document.querySelector( '[name="wpgeo_ob_robots"]' ).checked ? 1 : 0
		};
	}

	function saveData( data, callback ) {
		var xhr = new XMLHttpRequest();
		xhr.open( 'POST', ajaxUrl );
		xhr.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
		xhr.onload = function() { if ( callback ) callback(); };
		xhr.onerror = function() { if ( callback ) callback(); };

		var params = 'action=wpgeo_onboarding_save&nonce=' + encodeURIComponent( nonce );
		for ( var key in data ) {
			if ( 'object' === typeof data[key] ) {
				params += '&' + key + '=' + encodeURIComponent( JSON.stringify( data[key] ) );
			} else {
				params += '&' + key + '=' + encodeURIComponent( data[key] );
			}
		}
		xhr.send( params );
	}
})();
