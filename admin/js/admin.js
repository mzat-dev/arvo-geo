/**
 * Arvo GEO — Admin JavaScript
 *
 * Main admin script. Uses wpgeo object localized via wp_localize_script.
 * Available globals: wpgeo.ajax_url, wpgeo.nonce
 */
(function( $ ) {
	'use strict';

	if ( typeof wpgeo === 'undefined' ) {
		return;
	}

	$( document ).ready( function() {

		// Re-analyze button — Metabox (AJAX, no reload).
		$( '#wpgeo-analyze-btn' ).on( 'click', function() {
			var btn = $( this );
			var postId = btn.data( 'post-id' );
			btn.prop( 'disabled', true ).text( '...' );

			$.ajax( {
				url: wpgeo.ajax_url,
				type: 'POST',
				data: {
					action: 'wpgeo_analyze_post',
					nonce: wpgeo.nonce,
					post_id: postId
				},
				success: function( response ) {
					if ( response.success && response.data ) {
						var d = response.data;
						var score = d.total || 0;
						var color = score >= 70 ? '#00a32a' : ( score >= 40 ? '#dba617' : '#d63638' );
						var r = 30;
						var circumf = 2 * Math.PI * r;
						var dash = ( score / 100 ) * circumf;
						var gap = circumf - dash;

						// Update score circle.
						var svg = $( '#wpgeo-metabox-content svg' );
						svg.find( 'circle' ).eq(1).attr( { stroke: color, 'stroke-dasharray': dash + ' ' + gap } );
						svg.find( 'text' ).attr( 'fill', color ).text( score );

						// Update criteria list.
						var labels = {
							content_length: wpgeo.i18n_content_length || 'Content length',
							headings: wpgeo.i18n_headings || 'Heading structure',
							qa_format: wpgeo.i18n_qa_format || 'Q&A format',
							lists: wpgeo.i18n_lists || 'Structured lists',
							statistics: wpgeo.i18n_statistics || 'Data & statistics',
							sources: wpgeo.i18n_sources || 'Sources & citations',
							ai_summary: wpgeo.i18n_ai_summary || 'AI summary',
							keywords: wpgeo.i18n_keywords || 'GEO keywords',
							citation: wpgeo.i18n_citation || 'Citation name',
							quotable: wpgeo.i18n_quotable || 'Quotable content',
							freshness: wpgeo.i18n_freshness || 'Recent modification'
						};

						var ul = $( '#wpgeo-metabox-content ul' ).eq(0);
						ul.empty();
						$.each( d.criteria, function( key, c ) {
							var icon = c.status === 'good' ? '&#10004;' : ( c.status === 'ok' ? '&#9679;' : '&#10006;' );
							var ic = c.status === 'good' ? '#00a32a' : ( c.status === 'ok' ? '#dba617' : '#d63638' );
							var label = labels[ key ] || key;
							ul.append(
								'<li style="margin:2px 0;"><span style="color:' + ic + '">' + icon + '</span> ' +
								label +
								'<span style="float:right;color:#999;">' + c.score + '/' + c.max + '</span></li>'
							);
						} );
					}
				},
				complete: function() {
					btn.prop( 'disabled', false ).text( wpgeo.i18n_reanalyze || 'Re-analyze' );
				}
			} );
		} );

		// Regenerate llms.txt button.
		$( '#wpgeo-regen-llms' ).on( 'click', function() {
			var btn = $( this );
			var feedback = $( '#wpgeo-regen-feedback' );
			btn.prop( 'disabled', true );
			feedback.hide();

			$.ajax( {
				url: wpgeo.ajax_url,
				type: 'POST',
				data: {
					action: 'wpgeo_regenerate_llms',
					nonce: wpgeo.nonce
				},
				success: function( response ) {
					if ( response.success ) {
						feedback.text( response.data.message ).css( 'color', '#00a32a' ).fadeIn( 200 );
						setTimeout( function() { window.location.reload(); }, 1500 );
					} else {
						feedback.text( response.data ).css( 'color', '#d63638' ).fadeIn( 200 );
					}
				},
				error: function() {
					feedback.text( 'Error' ).css( 'color', '#d63638' ).fadeIn( 200 );
				},
				complete: function() {
					btn.prop( 'disabled', false );
				}
			} );
		} );

		// Add URL pattern rule — Access Control page.
		$( '#wpgeo-add-rule' ).on( 'click', function() {
			var row = '<tr>' +
				'<td><input type="text" name="rule_pattern[]" value="" class="regular-text" placeholder="/example/*"></td>' +
				'<td><select name="rule_action[]"><option value="block">Block</option><option value="allow">Allow</option></select></td>' +
				'<td><select name="rule_scope[]"><option value="all">All crawlers</option><option value="training">Training only</option><option value="search">Search only</option><option value="user">User only</option></select></td>' +
				'</tr>';
			$( '#wpgeo-url-rules tbody' ).append( row );
		} );

		// Copy to clipboard — Robots.txt page.
		$( '#wpgeo-copy-robots' ).on( 'click', function() {
			var textarea = document.getElementById( 'wpgeo-robots-text' );
			if ( ! textarea ) {
				return;
			}
			textarea.select();
			textarea.setSelectionRange( 0, 99999 );

			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( textarea.value ).then( function() {
					$( '#wpgeo-copy-feedback' ).fadeIn( 200 ).delay( 1500 ).fadeOut( 200 );
				} );
			} else {
				document.execCommand( 'copy' );
				$( '#wpgeo-copy-feedback' ).fadeIn( 200 ).delay( 1500 ).fadeOut( 200 );
			}
		} );

		// ========================================
		// AI Generation — Metabox "Generate with AI" button.
		// ========================================
		if ( ! wpgeo.has_api_key ) {
			$( '.wpgeo-ai-generate-btn' ).prop( 'disabled', true ).attr( 'title', 'Configure OpenRouter API key first' ).css( 'opacity', '0.5' );
		}

		$( '.wpgeo-ai-generate-btn' ).on( 'click', function() {
			var btn = $( this );
			var postId = btn.data( 'post-id' );
			var type = btn.data( 'type' ) || 'all';
			btn.prop( 'disabled', true ).text( 'Generating...' );

			$.ajax( {
				url: wpgeo.ajax_url,
				type: 'POST',
				data: {
					action: 'wpgeo_ai_generate',
					nonce: wpgeo.nonce,
					post_id: postId,
					type: type
				},
				success: function( response ) {
					if ( response.success && response.data ) {
						var d = response.data;
						if ( d.summary && d.summary.value ) {
							$( '#wpgeo-ai-summary' ).val( d.summary.value );
						}
						if ( d.keywords && d.keywords.value ) {
							$( '#wpgeo-keywords' ).val( d.keywords.value );
						}
						if ( d.citation && d.citation.value ) {
							$( '#wpgeo-citation' ).val( d.citation.value );
						}
						if ( d.faq && d.faq.value && d.faq.value.length ) {
							var $list = $( '#wpgeo-faq-list' );
							$list.empty();
							$.each( d.faq.value, function( i, item ) {
								$list.append( wpgeoFaqItemHtml( i, item.question || '', item.answer || '' ) );
							} );
						}
					} else {
						alert( 'Generation failed: ' + ( response.data || 'Unknown error' ) );
					}
				},
				error: function() {
					alert( 'Network error. Please try again.' );
				},
				complete: function() {
					btn.prop( 'disabled', false ).text( 'Generate with AI' );
				}
			} );
		} );

		// ========================================
		// FAQ — add / remove items in metabox.
		// ========================================
		function wpgeoFaqItemHtml( idx, q, a ) {
			return '<div class="wpgeo-faq-item" style="background:#f9f9f9;border:1px solid #e5e7eb;border-radius:6px;padding:8px;margin:6px 0;">' +
				'<input type="text" name="wpgeo_faq[' + idx + '][question]" value="' + $( '<span>' ).text( q ).html() + '" placeholder="Question" style="width:100%;margin-bottom:4px;font-weight:600;">' +
				'<textarea name="wpgeo_faq[' + idx + '][answer]" rows="2" placeholder="Answer" style="width:100%;">' + $( '<span>' ).text( a ).html() + '</textarea>' +
				'<button type="button" class="wpgeo-faq-remove" style="color:#d63638;border:none;background:none;cursor:pointer;font-size:11px;padding:2px 0;">Remove</button>' +
				'</div>';
		}

		$( '#wpgeo-faq-add' ).on( 'click', function() {
			var idx = $( '#wpgeo-faq-list .wpgeo-faq-item' ).length;
			$( '#wpgeo-faq-list' ).append( wpgeoFaqItemHtml( idx, '', '' ) );
		} );

		$( document ).on( 'click', '.wpgeo-faq-remove', function() {
			$( this ).closest( '.wpgeo-faq-item' ).remove();
			// Re-index names.
			$( '#wpgeo-faq-list .wpgeo-faq-item' ).each( function( i ) {
				$( this ).find( 'input' ).attr( 'name', 'wpgeo_faq[' + i + '][question]' );
				$( this ).find( 'textarea' ).attr( 'name', 'wpgeo_faq[' + i + '][answer]' );
			} );
		} );

		// ========================================
		// AI Bulk Generation Tool.
		// ========================================
		var bulkRunning = false;
		var bulkQueue = [];
		var bulkProcessed = 0;
		var bulkTotal = 0;

		$( '#wpgeo-bulk-start' ).on( 'click', function() {
			var postType = $( '#wpgeo-bulk-post-type' ).val();
			var onlyEmpty = $( '#wpgeo-bulk-only-empty' ).is( ':checked' ) ? 1 : 0;

			$( '#wpgeo-bulk-start' ).prop( 'disabled', true );
			$( '#wpgeo-bulk-stop' ).show();
			$( '#wpgeo-bulk-progress' ).show();
			$( '#wpgeo-bulk-log' ).show().empty();
			$( '#wpgeo-bulk-status' ).text( 'Loading posts...' );

			// Get list of posts to process.
			$.ajax( {
				url: wpgeo.ajax_url,
				type: 'POST',
				data: {
					action: 'wpgeo_ai_bulk_stats',
					nonce: wpgeo.nonce,
					post_type: postType,
					only_empty: onlyEmpty
				},
				success: function( response ) {
					if ( response.success && response.data.post_ids.length > 0 ) {
						bulkQueue = response.data.post_ids;
						bulkTotal = bulkQueue.length;
						bulkProcessed = 0;
						bulkRunning = true;
						$( '#wpgeo-bulk-status' ).text( '0/' + bulkTotal + ' posts processed' );
						bulkProcessNext();
					} else {
						$( '#wpgeo-bulk-status' ).text( 'No posts to process.' );
						$( '#wpgeo-bulk-start' ).prop( 'disabled', false );
						$( '#wpgeo-bulk-stop' ).hide();
					}
				}
			} );
		} );

		$( '#wpgeo-bulk-stop' ).on( 'click', function() {
			bulkRunning = false;
			$( '#wpgeo-bulk-status' ).text( 'Stopped. ' + bulkProcessed + '/' + bulkTotal + ' processed.' );
			$( '#wpgeo-bulk-start' ).prop( 'disabled', false );
			$( '#wpgeo-bulk-stop' ).hide();
		} );

		function bulkProcessNext() {
			if ( ! bulkRunning || bulkQueue.length === 0 ) {
				bulkRunning = false;
				$( '#wpgeo-bulk-status' ).text( 'Complete! ' + bulkProcessed + '/' + bulkTotal + ' posts processed.' );
				$( '#wpgeo-bulk-start' ).prop( 'disabled', false );
				$( '#wpgeo-bulk-stop' ).hide();
				return;
			}

			var postId = bulkQueue.shift();
			$( '#wpgeo-bulk-status' ).text( ( bulkProcessed + 1 ) + '/' + bulkTotal + ' — Processing...' );

			$.ajax( {
				url: wpgeo.ajax_url,
				type: 'POST',
				data: {
					action: 'wpgeo_ai_bulk_generate_next',
					nonce: wpgeo.nonce,
					post_id: postId,
					types: [ 'summary', 'faq', 'keywords' ]
				},
				success: function( response ) {
					bulkProcessed++;
					var pct = Math.round( ( bulkProcessed / bulkTotal ) * 100 );
					$( '#wpgeo-bulk-bar' ).css( 'width', pct + '%' );
					$( '#wpgeo-bulk-status' ).text( bulkProcessed + '/' + bulkTotal + ' posts processed' );

					if ( response.success ) {
						var d = response.data;
						var line = '&#10004; ' + d.title;
						Object.keys( d.results ).forEach( function( k ) {
							line += ' [' + k + ': ' + d.results[k] + ']';
						} );
						$( '#wpgeo-bulk-log' ).append( '<div>' + line + '</div>' );
					} else {
						$( '#wpgeo-bulk-log' ).append( '<div style="color:#d63638;">&#10006; Post #' + postId + ': ' + ( response.data || 'Error' ) + '</div>' );
					}

					// Scroll to bottom.
					var logEl = document.getElementById( 'wpgeo-bulk-log' );
					if ( logEl ) logEl.scrollTop = logEl.scrollHeight;
				},
				error: function() {
					bulkProcessed++;
					$( '#wpgeo-bulk-log' ).append( '<div style="color:#d63638;">&#10006; Post #' + postId + ': Network error</div>' );
				},
				complete: function() {
					// Delay before next call (server-side also delays, but this adds client-side pacing).
					setTimeout( bulkProcessNext, 500 );
				}
			} );
		}

		// ========================================
		// Dashboard — AJAX Widget Loading.
		// ========================================

		var $dashboard = $( '.wpgeo-dashboard' );
		if ( $dashboard.length ) {
			var currentRange = $dashboard.data( 'range' ) || '30d';

			function wpgeoLoadWidget( $card ) {
				var widgetId = $card.data( 'widget' );
				var $content = $card.find( '.wpgeo-widget-content' );

				$card.removeClass( 'wpgeo-widget-loaded' ).addClass( 'wpgeo-widget-loading' );
				$content.html( '<div class="wpgeo-skeleton" style="height:80px;"></div>' );

				$.ajax( {
					url: wpgeo.ajax_url,
					type: 'POST',
					data: {
						action: 'wpgeo_dashboard_widget',
						nonce: wpgeo.nonce,
						widget: widgetId,
						range: currentRange
					},
					success: function( response ) {
						if ( response.success && response.data.html ) {
							$content.html( response.data.html );
						} else {
							$content.html( '<p style="color:#999;">No data available.</p>' );
						}
						$card.removeClass( 'wpgeo-widget-loading' ).addClass( 'wpgeo-widget-loaded' );
					},
					error: function() {
						$content.html( '<p style="color:#d63638;">Error loading widget.</p>' );
						$card.removeClass( 'wpgeo-widget-loading' ).addClass( 'wpgeo-widget-loaded' );
					}
				} );
			}

			function wpgeoLoadAllWidgets() {
				$dashboard.find( '.wpgeo-card[data-widget]' ).each( function() {
					wpgeoLoadWidget( $( this ) );
				} );
			}

			// Load all widgets on page ready.
			wpgeoLoadAllWidgets();

			// Time range selector — reload via AJAX, no page refresh.
			$dashboard.find( '.wpgeo-range-btn' ).on( 'click', function( e ) {
				e.preventDefault();
				var $btn = $( this );
				currentRange = $btn.data( 'range' );
				$dashboard.data( 'range', currentRange );
				$dashboard.find( '.wpgeo-range-btn' ).removeClass( 'active' );
				$btn.addClass( 'active' );
				wpgeoLoadAllWidgets();
			} );
		}

	} );

})( jQuery );
