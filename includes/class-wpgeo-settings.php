<?php
/**
 * Settings class.
 *
 * Handles admin pages, menu registration, options management,
 * and SEO plugin detection.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Settings {

	/**
	 * Option name for all plugin settings.
	 */
	const OPTION_NAME = 'wpgeo_settings';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_init', array( $this, 'handle_settings_save' ) );
	}

	/**
	 * Enqueue admin CSS and JS on plugin pages only.
	 *
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		$plugin_pages = array(
			'toplevel_page_arvo-geo',
			'arvo-geo_page_wpgeo-settings',
			'arvo-geo_page_wpgeo-llms-txt',
			'arvo-geo_page_wpgeo-robots',
			'arvo-geo_page_wpgeo-access-control',
			'arvo-geo_page_wpgeo-dashboard',
			'arvo-geo_page_wpgeo-ai-generation',
		);

		$is_edit_page = in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true );

		if ( ! in_array( $hook_suffix, $plugin_pages, true ) && ! $is_edit_page ) {
			return;
		}

		wp_enqueue_style(
			'wpgeo-admin',
			WPGEO_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			WPGEO_VERSION
		);

		wp_enqueue_script(
			'wpgeo-admin',
			WPGEO_PLUGIN_URL . 'admin/js/admin.js',
			array( 'jquery' ),
			WPGEO_VERSION,
			true
		);

		wp_localize_script( 'wpgeo-admin', 'wpgeo', array(
			'ajax_url'           => admin_url( 'admin-ajax.php' ),
			'nonce'              => wp_create_nonce( 'wpgeo_nonce' ),
			'i18n_reanalyze'     => __( 'Re-analyze', 'arvo-geo' ),
			'i18n_content_length' => __( 'Content length', 'arvo-geo' ),
			'i18n_headings'      => __( 'Heading structure', 'arvo-geo' ),
			'i18n_qa_format'     => __( 'Q&A format', 'arvo-geo' ),
			'i18n_lists'         => __( 'Structured lists', 'arvo-geo' ),
			'i18n_statistics'    => __( 'Data & statistics', 'arvo-geo' ),
			'i18n_sources'       => __( 'Sources & citations', 'arvo-geo' ),
			'i18n_ai_summary'    => __( 'AI summary', 'arvo-geo' ),
			'i18n_keywords'      => __( 'GEO keywords', 'arvo-geo' ),
			'i18n_citation'      => __( 'Citation name', 'arvo-geo' ),
			'i18n_quotable'      => __( 'Quotable content', 'arvo-geo' ),
			'i18n_freshness'     => __( 'Recent modification', 'arvo-geo' ),
			'has_api_key'        => WPGEO_AI_Generator::is_available() ? 1 : 0,
		) );
	}

	/**
	 * Register admin menu and pages.
	 *
	 * Menu order:
	 * 1. Dashboard (landing page)
	 * 2. AI Access Control
	 * 3. llms.txt
	 * 4. AI Crawlers
	 * 5. Crawler Dashboard
	 * 6. Settings
	 */
	public function register_menu() {
		// Radar icon as inline SVG (base64-encoded for WP menu).
		// WordPress auto-colors menu icons — must NOT use hardcoded colors.
		$icon_svg = 'data:image/svg+xml;base64,' . base64_encode(
			'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">'
			. '<circle cx="10" cy="10" r="3" fill="none" stroke="currentColor" stroke-width="1.2"/>'
			. '<circle cx="10" cy="10" r="6" fill="none" stroke="currentColor" stroke-width="1.2"/>'
			. '<circle cx="10" cy="10" r="9" fill="none" stroke="currentColor" stroke-width="1.2"/>'
			. '<circle cx="10" cy="10" r="1.2" fill="currentColor"/>'
			. '<circle cx="14.5" cy="5.5" r="1.2" fill="currentColor"/>'
			. '<circle cx="4" cy="8" r="1.2" fill="currentColor"/>'
			. '<circle cx="13" cy="14" r="1.2" fill="currentColor"/>'
			. '</svg>'
		);

		add_menu_page(
			__( 'Arvo GEO', 'arvo-geo' ),
			__( 'Arvo GEO', 'arvo-geo' ),
			'manage_options',
			'arvo-geo',
			array( $this, 'render_dashboard_page' ),
			$icon_svg,
			81
		);

		// 1. Dashboard (default landing page).
		add_submenu_page(
			'arvo-geo',
			__( 'Dashboard', 'arvo-geo' ),
			__( 'Dashboard', 'arvo-geo' ),
			'manage_options',
			'arvo-geo',
			array( $this, 'render_dashboard_page' )
		);

		// 2. AI Access Control.
		add_submenu_page(
			'arvo-geo',
			__( 'AI Access Control', 'arvo-geo' ),
			__( 'AI Access Control', 'arvo-geo' ),
			'manage_options',
			'wpgeo-access-control',
			array( $this, 'render_access_control_page' )
		);

		// 4. llms.txt.
		add_submenu_page(
			'arvo-geo',
			__( 'llms.txt', 'arvo-geo' ),
			__( 'llms.txt', 'arvo-geo' ),
			'manage_options',
			'wpgeo-llms-txt',
			array( $this, 'render_llms_txt_page' )
		);

		// 5. Robots.txt.
		add_submenu_page(
			'arvo-geo',
			__( 'Robots.txt', 'arvo-geo' ),
			__( 'Robots.txt', 'arvo-geo' ),
			'manage_options',
			'wpgeo-robots',
			array( $this, 'render_robots_page' )
		);

		// 6. Content AI.
		add_submenu_page(
			'arvo-geo',
			__( 'Content AI', 'arvo-geo' ),
			__( 'Content AI', 'arvo-geo' ),
			'manage_options',
			'wpgeo-ai-generation',
			array( $this, 'render_ai_generation_page' )
		);

		// 7. Settings (last).
		add_submenu_page(
			'arvo-geo',
			__( 'Settings', 'arvo-geo' ),
			__( 'Settings', 'arvo-geo' ),
			'manage_options',
			'wpgeo-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Render the dashboard page (default landing).
	 */
	public function render_dashboard_page() {
		WPGEO_Dashboard::render_page();
	}

	/**
	 * Detect which SEO plugin is active, if any.
	 *
	 * @return string|false Plugin name or false if none detected.
	 */
	public static function detect_seo_plugin() {
		if ( defined( 'WPSEO_VERSION' ) ) {
			return 'yoast';
		}
		if ( class_exists( 'RankMath' ) ) {
			return 'rank_math';
		}
		if ( function_exists( 'aioseo' ) ) {
			return 'aioseo';
		}
		if ( function_exists( 'seopress_init' ) || defined( 'SEOPRESS_VERSION' ) ) {
			return 'seopress';
		}
		if ( defined( 'THE_SEO_FRAMEWORK_VERSION' ) ) {
			return 'the_seo_framework';
		}
		if ( defined( 'SQ_VERSION' ) || class_exists( 'SQ_Classes_ObjController' ) ) {
			return 'squirrly';
		}
		if ( class_exists( 'SlimSEO\\Plugin' ) || function_exists( 'slim_seo' ) ) {
			return 'slim_seo';
		}

		return false;
	}

	/**
	 * Get meta description for a post using a 10-level fallback chain.
	 *
	 * 1. Custom _wpgeo_ai_summary
	 * 2. Yoast metadesc
	 * 3. Rank Math description
	 * 4. AIOSEO description
	 * 5. SEOPress description
	 * 6. The SEO Framework description
	 * 7. Squirrly keyword/description
	 * 8. Slim SEO description
	 * 9. WordPress excerpt
	 * 10. Auto-generate from first 40 words of content
	 *
	 * @param int $post_id Post ID.
	 * @return string Meta description.
	 */
	public static function get_meta_description( $post_id ) {
		// 1. Custom AI summary.
		$value = get_post_meta( $post_id, '_wpgeo_ai_summary', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 2. Yoast SEO.
		$value = get_post_meta( $post_id, '_yoast_wpseo_metadesc', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 3. Rank Math.
		$value = get_post_meta( $post_id, 'rank_math_description', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 4. AIOSEO.
		$value = get_post_meta( $post_id, '_aioseo_description', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 5. SEOPress.
		$value = get_post_meta( $post_id, '_seopress_titles_desc', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 6. The SEO Framework.
		$value = get_post_meta( $post_id, '_genesis_description', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 7. Squirrly.
		$value = get_post_meta( $post_id, '_sq_post_keyword', true );
		if ( ! empty( $value ) && is_array( $value ) && isset( $value['description'] ) ) {
			return $value['description'];
		}

		// 8. Slim SEO.
		$value = get_post_meta( $post_id, 'slim_seo_description', true );
		if ( ! empty( $value ) ) {
			return $value;
		}

		// 9. WordPress excerpt.
		$post = get_post( $post_id );
		if ( $post && ! empty( $post->post_excerpt ) ) {
			return wp_trim_words( $post->post_excerpt, 40, '...' );
		}

		// 10. Auto-generate from content.
		if ( $post && ! empty( $post->post_content ) ) {
			$text = wp_strip_all_tags( $post->post_content );
			return wp_trim_words( $text, 40, '...' );
		}

		return '';
	}

	/**
	 * Handle settings form save.
	 */
	public function handle_settings_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// AI Generation settings (separate page, separate nonce).
		if ( ! empty( $_POST['wpgeo_ai_settings_save'] ) && isset( $_POST['wpgeo_ai_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpgeo_ai_settings_nonce'] ) ), 'wpgeo_save_ai_settings' ) ) {
			$settings = self::get_settings();

			if ( ! empty( $_POST['openrouter_api_key'] ) ) {
				$key = sanitize_text_field( wp_unslash( $_POST['openrouter_api_key'] ) );
				WPGEO_AI_Generator::save_api_key( $key );
				$settings['openrouter_api_key'] = '••••••••';
			}
			if ( isset( $_POST['ai_generation_model'] ) ) {
				$settings['ai_generation_model'] = sanitize_text_field( wp_unslash( $_POST['ai_generation_model'] ) );
			}
			$settings['ai_auto_generate']     = isset( $_POST['ai_auto_generate'] ) ? 1 : 0;
			$settings['ai_generate_summary']  = isset( $_POST['ai_generate_summary'] ) ? 1 : 0;
			$settings['ai_generate_faq']      = isset( $_POST['ai_generate_faq'] ) ? 1 : 0;
			$settings['ai_generate_keywords'] = isset( $_POST['ai_generate_keywords'] ) ? 1 : 0;
			if ( isset( $_POST['ai_api_delay'] ) ) {
				$settings['ai_api_delay'] = absint( $_POST['ai_api_delay'] );
			}

			update_option( 'wpgeo_settings', $settings );
			add_settings_error( 'wpgeo_settings', 'wpgeo_saved', __( 'AI settings saved.', 'arvo-geo' ), 'success' );
			return;
		}

		// Main settings page.
		if ( ! isset( $_POST['wpgeo_settings_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpgeo_settings_nonce'] ) ), 'wpgeo_save_settings' ) ) {
			return;
		}

		$settings = self::get_settings();

		// Module toggles.
		$toggles = array(
			'enable_schema', 'enable_llms_txt', 'enable_meta_tags',
			'enable_robots_hints', 'enable_content_analysis', 'enable_tracker',
			'freshness_signal',
		);
		foreach ( $toggles as $key ) {
			$settings[ $key ] = isset( $_POST[ $key ] ) ? 1 : 0;
		}

		// Site identity.
		if ( isset( $_POST['site_description'] ) ) {
			$settings['site_description'] = sanitize_textarea_field( wp_unslash( $_POST['site_description'] ) );
		}
		if ( isset( $_POST['site_entity_type'] ) ) {
			$settings['site_entity_type'] = sanitize_text_field( wp_unslash( $_POST['site_entity_type'] ) );
		}

		// llms.txt.
		if ( isset( $_POST['llms_txt_max_posts'] ) ) {
			$settings['llms_txt_max_posts'] = absint( $_POST['llms_txt_max_posts'] );
			$settings['llms_txt_max_posts'] = max( 10, min( 200, $settings['llms_txt_max_posts'] ) );
		}
		if ( isset( $_POST['llms_txt_post_types'] ) && is_array( $_POST['llms_txt_post_types'] ) ) {
			$settings['llms_txt_post_types'] = array_map( 'sanitize_text_field', wp_unslash( $_POST['llms_txt_post_types'] ) );
		} else {
			$settings['llms_txt_post_types'] = array();
		}

		// Tracker.
		if ( isset( $_POST['tracker_retention_days'] ) ) {
			$settings['tracker_retention_days'] = absint( $_POST['tracker_retention_days'] );
			$settings['tracker_retention_days'] = max( 7, min( 365, $settings['tracker_retention_days'] ) );
		}

		// Robots.txt.
		if ( isset( $_POST['auto_modify_robots'] ) ) {
			$settings['auto_modify_robots'] = 1;
		} elseif ( isset( $_POST['wpgeo_settings_nonce'] ) ) {
			$settings['auto_modify_robots'] = 0;
		}

		update_option( self::OPTION_NAME, $settings );

		add_settings_error( 'wpgeo_settings', 'settings_updated', __( 'Settings saved.', 'arvo-geo' ), 'updated' );
	}

	/**
	 * Render the settings page.
	 */
	public function render_settings_page() {
		$settings     = self::get_settings();
		$entity_types = array( 'Organization', 'Person', 'LocalBusiness', 'NewsMediaOrganization', 'EducationalOrganization' );
		$post_types   = get_post_types( array( 'public' => true ), 'objects' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arvo GEO — Settings', 'arvo-geo' ); ?></h1>
			<?php settings_errors( 'wpgeo_settings' ); ?>
			<form method="post" action="">
				<?php wp_nonce_field( 'wpgeo_save_settings', 'wpgeo_settings_nonce' ); ?>

				<h2><?php esc_html_e( 'Module Toggles', 'arvo-geo' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Schema JSON-LD', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_schema" value="1" <?php checked( $settings['enable_schema'], 1 ); ?>> <?php esc_html_e( 'Generate AI-optimized structured data', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'llms.txt', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_llms_txt" value="1" <?php checked( $settings['enable_llms_txt'], 1 ); ?>> <?php esc_html_e( 'Auto-generate /llms.txt file', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'AI Meta Tags', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_meta_tags" value="1" <?php checked( $settings['enable_meta_tags'], 1 ); ?>> <?php esc_html_e( 'Inject ai-* meta tags', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Robots.txt Hints', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_robots_hints" value="1" <?php checked( $settings['enable_robots_hints'], 1 ); ?>> <?php esc_html_e( 'Show AI crawler rules suggestions', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Auto-Modify robots.txt', 'arvo-geo' ); ?></th>
						<td>
							<label><input type="checkbox" name="auto_modify_robots" value="1" <?php checked( $settings['auto_modify_robots'], 1 ); ?>> <?php esc_html_e( 'Automatically add AI crawler rules to robots.txt', 'arvo-geo' ); ?></label>
							<p class="description"><?php esc_html_e( 'Uses the WordPress robots_txt filter. Does not work if a physical robots.txt file exists.', 'arvo-geo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Content Analysis', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_content_analysis" value="1" <?php checked( $settings['enable_content_analysis'], 1 ); ?>> <?php esc_html_e( 'GEO scoring in post editor', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Crawler Tracker', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="enable_tracker" value="1" <?php checked( $settings['enable_tracker'], 1 ); ?>> <?php esc_html_e( 'Track AI crawler visits', 'arvo-geo' ); ?></label></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Freshness Signal', 'arvo-geo' ); ?></th>
						<td><label><input type="checkbox" name="freshness_signal" value="1" <?php checked( $settings['freshness_signal'], 1 ); ?>> <?php esc_html_e( 'Include modification date signals', 'arvo-geo' ); ?></label></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Site Identity', 'arvo-geo' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="wpgeo-site-description"><?php esc_html_e( 'AI Site Description', 'arvo-geo' ); ?></label></th>
						<td>
							<textarea id="wpgeo-site-description" name="site_description" rows="3" class="large-text"><?php echo esc_textarea( $settings['site_description'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'A concise description of your site for AI crawlers (1-2 sentences).', 'arvo-geo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><label for="wpgeo-entity-type"><?php esc_html_e( 'Entity Type', 'arvo-geo' ); ?></label></th>
						<td>
							<select id="wpgeo-entity-type" name="site_entity_type">
								<?php foreach ( $entity_types as $type ) : ?>
									<option value="<?php echo esc_attr( $type ); ?>" <?php selected( $settings['site_entity_type'], $type ); ?>><?php echo esc_html( $type ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'llms.txt Configuration', 'arvo-geo' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="wpgeo-llms-max"><?php esc_html_e( 'Max URLs', 'arvo-geo' ); ?></label></th>
						<td>
							<input type="number" id="wpgeo-llms-max" name="llms_txt_max_posts" value="<?php echo esc_attr( $settings['llms_txt_max_posts'] ); ?>" min="10" max="200" class="small-text">
							<p class="description"><?php esc_html_e( 'Maximum number of content URLs to include (10-200).', 'arvo-geo' ); ?></p>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Post Types', 'arvo-geo' ); ?></th>
						<td>
							<?php foreach ( $post_types as $pt ) : ?>
								<?php if ( 'attachment' === $pt->name ) { continue; } ?>
								<label style="display:block;margin-bottom:4px;">
									<input type="checkbox" name="llms_txt_post_types[]" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, $settings['llms_txt_post_types'], true ) ); ?>>
									<?php echo esc_html( $pt->label ); ?>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Tracker Settings', 'arvo-geo' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><label for="wpgeo-retention"><?php esc_html_e( 'Raw Log Retention', 'arvo-geo' ); ?></label></th>
						<td>
							<input type="number" id="wpgeo-retention" name="tracker_retention_days" value="<?php echo esc_attr( $settings['tracker_retention_days'] ); ?>" min="7" max="365" class="small-text">
							<?php esc_html_e( 'days', 'arvo-geo' ); ?>
							<p class="description"><?php esc_html_e( 'Raw crawler log entries older than this will be automatically purged.', 'arvo-geo' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Settings', 'arvo-geo' ) ); ?>
			</form>

			<?php // Scheduling Health panel. ?>
			<h2><?php esc_html_e( 'Scheduling Health', 'arvo-geo' ); ?></h2>
			<table class="widefat striped" style="max-width:600px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Task', 'arvo-geo' ); ?></th>
						<th><?php esc_html_e( 'Last Run', 'arvo-geo' ); ?></th>
						<th><?php esc_html_e( 'Status', 'arvo-geo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$tasks = array(
						array(
							'label' => __( 'Daily Maintenance', 'arvo-geo' ),
							'key'   => 'wpgeo_last_daily_maintenance',
						),
						);
					foreach ( $tasks as $task ) :
						$last = get_transient( $task['key'] );
						if ( is_array( $last ) && isset( $last['timestamp'] ) ) {
							$last = strtotime( $last['timestamp'] );
						}
						$overdue = $last && ( time() - (int) $last ) > 93600;
					?>
					<tr>
						<td><?php echo esc_html( $task['label'] ); ?></td>
						<td>
							<?php if ( $last ) : ?>
								<?php echo esc_html( human_time_diff( (int) $last, time() ) ); ?> <?php esc_html_e( 'ago', 'arvo-geo' ); ?>
							<?php else : ?>
								<em><?php esc_html_e( 'Never', 'arvo-geo' ); ?></em>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( ! $last ) : ?>
								<span style="color:#dba617;">&#9679; <?php esc_html_e( 'Pending', 'arvo-geo' ); ?></span>
							<?php elseif ( $overdue ) : ?>
								<span style="color:#d63638;">&#10006; <?php esc_html_e( 'Overdue', 'arvo-geo' ); ?></span>
							<?php else : ?>
								<span style="color:#00a32a;">&#10004; <?php esc_html_e( 'OK', 'arvo-geo' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php // Database size info. ?>
			<?php
			global $wpdb;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$log_rows   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpdb->prefix . 'wpgeo_crawler_log' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$daily_rows = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpdb->prefix . 'wpgeo_crawler_daily' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ref_rows   = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpdb->prefix . 'wpgeo_ai_referrals' ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$total_size = $wpdb->get_var( $wpdb->prepare(
				"SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2)
				FROM information_schema.tables
				WHERE table_schema = DATABASE() AND table_name LIKE %s",
				$wpdb->esc_like( $wpdb->prefix . 'wpgeo_' ) . '%'
			) );
			?>
			<h2 style="margin-top:20px;"><?php esc_html_e( 'Database Usage', 'arvo-geo' ); ?></h2>
			<table class="widefat striped" style="max-width:600px;">
				<tbody>
					<tr><td><?php esc_html_e( 'Raw Crawler Log', 'arvo-geo' ); ?></td><td><?php echo esc_html( number_format_i18n( $log_rows ) ); ?> <?php esc_html_e( 'rows', 'arvo-geo' ); ?></td></tr>
					<tr><td><?php esc_html_e( 'Daily Aggregates', 'arvo-geo' ); ?></td><td><?php echo esc_html( number_format_i18n( $daily_rows ) ); ?> <?php esc_html_e( 'rows', 'arvo-geo' ); ?></td></tr>
					<tr><td><?php esc_html_e( 'AI Referrals', 'arvo-geo' ); ?></td><td><?php echo esc_html( number_format_i18n( $ref_rows ) ); ?> <?php esc_html_e( 'rows', 'arvo-geo' ); ?></td></tr>
					<tr><td><strong><?php esc_html_e( 'Total Size', 'arvo-geo' ); ?></strong></td><td><strong><?php echo esc_html( $total_size ?: '0' ); ?> MB</strong></td></tr>
				</tbody>
			</table>
			<?php if ( $log_rows > 500000 ) : ?>
				<p style="color:#d63638;margin-top:8px;"><?php esc_html_e( 'Raw log exceeds 500K rows. Auto-retention has reduced to 30 days.', 'arvo-geo' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the AI Generation admin page.
	 */
	public function render_ai_generation_page() {
		$settings    = self::get_settings();
		$has_key     = ! empty( $settings['openrouter_api_key'] );
		$masked_key  = '';
		if ( $has_key ) {
			$real_key   = WPGEO_AI_Generator::get_api_key();
			$masked_key = ! empty( $real_key ) ? substr( $real_key, 0, 5 ) . '••••••••' . substr( $real_key, -4 ) : '';
		}
		$models      = WPGEO_AI_Generator::get_available_models();
		$today       = gmdate( 'Y-m-d' );
		$usage_today = (int) get_transient( 'wpgeo_ai_usage_' . $today );
		$log         = get_option( 'wpgeo_ai_generation_log', array() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arvo GEO — Content AI', 'arvo-geo' ); ?></h1>

			<div style="display:flex;align-items:center;gap:16px;margin:15px 0;">
				<div style="padding:10px 20px;background:#fff;border:1px solid #ddd;border-radius:8px;text-align:center;flex-shrink:0;">
					<div style="font-size:24px;font-weight:700;"><?php echo esc_html( $usage_today ); ?></div>
					<div style="font-size:12px;color:#666;"><?php esc_html_e( 'API Calls Today', 'arvo-geo' ); ?></div>
				</div>
				<div style="flex:1;"><?php settings_errors( 'wpgeo_settings' ); ?></div>
			</div>

			<div class="notice notice-info is-dismissible" style="margin:15px 0;">
				<p><?php esc_html_e( 'When you use Content AI, your post content is sent to OpenRouter\'s API for processing. No data is sent without your explicit action (clicking "Generate" or triggering bulk generation).', 'arvo-geo' ); ?></p>
			</div>

			<?php // Status card. ?>
			<div style="display:flex;gap:16px;margin:20px 0;">
				<div style="padding:16px 24px;background:<?php echo esc_attr( $has_key ? '#dcfce7' : '#fee2e2' ); ?>;border-radius:8px;flex:1;">
					<strong><?php echo esc_html( $has_key ? '✔ API Key Configured' : '✖ API Key Not Configured' ); ?></strong>
					<?php if ( ! $has_key ) : ?>
						<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px 20px;margin-top:12px;font-size:13px;line-height:1.8;">
							<strong style="font-size:14px;"><?php esc_html_e( 'How to get a free API key:', 'arvo-geo' ); ?></strong>
							<ol style="margin:8px 0 0;padding-left:20px;color:#374151;">
								<li><?php printf(
									/* translators: %s: link to openrouter.ai */
									esc_html__( 'Go to %s and create a free account', 'arvo-geo' ),
									'<a href="https://openrouter.ai" target="_blank" rel="noopener">openrouter.ai</a>'
								); ?></li>
								<li><?php esc_html_e( 'Click "Keys" in the left sidebar', 'arvo-geo' ); ?></li>
								<li><?php esc_html_e( 'Click "Create Key", give it a name (e.g. "Arvo GEO")', 'arvo-geo' ); ?></li>
								<li><?php esc_html_e( 'Copy the key (starts with sk-or-v1-) and paste it in the field below', 'arvo-geo' ); ?></li>
							</ol>
							<p style="margin:8px 0 0;color:#6b7280;font-size:12px;">
								<?php esc_html_e( 'Free tier includes limited usage of many AI models. Your key is encrypted with AES-256-CBC and never leaves your server.', 'arvo-geo' ); ?>
							</p>
						</div>
					<?php endif; ?>
				</div>
			</div>

			<?php // Settings form. ?>
			<form method="post" action="">
				<?php wp_nonce_field( 'wpgeo_save_ai_settings', 'wpgeo_ai_settings_nonce' ); ?>
				<input type="hidden" name="wpgeo_ai_settings_save" value="1">

				<table class="form-table">
					<tr>
						<th><label for="wpgeo-openrouter-key"><?php esc_html_e( 'OpenRouter API Key', 'arvo-geo' ); ?></label></th>
						<td>
							<input type="password" id="wpgeo-openrouter-key" name="openrouter_api_key"
								value="" placeholder="<?php echo $has_key ? esc_attr( $masked_key ) : ''; ?>"
								class="regular-text" autocomplete="off">
							<?php if ( $has_key ) : ?>
								<p class="description" style="color:var(--wpgeo-score-good);"><?php esc_html_e( 'Key saved and encrypted. Enter a new value to replace.', 'arvo-geo' ); ?></p>
							<?php else : ?>
								<p class="description"><?php esc_html_e( 'Get a free key at openrouter.ai/keys — stored encrypted.', 'arvo-geo' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th><label for="wpgeo-ai-model"><?php esc_html_e( 'AI Model', 'arvo-geo' ); ?></label></th>
						<td>
							<select id="wpgeo-ai-model" name="ai_generation_model">
								<?php foreach ( $models as $id => $label ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['ai_generation_model'], $id ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Auto-Generate on Save', 'arvo-geo' ); ?></th>
						<td>
							<label><input type="checkbox" name="ai_auto_generate" value="1" <?php checked( $settings['ai_auto_generate'], 1 ); ?>> <?php esc_html_e( 'Generate AI content when a post is published (if fields are empty)', 'arvo-geo' ); ?></label>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Generate', 'arvo-geo' ); ?></th>
						<td>
							<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="ai_generate_summary" value="1" <?php checked( $settings['ai_generate_summary'], 1 ); ?>> <?php esc_html_e( 'AI Summary (for ai-summary meta tag)', 'arvo-geo' ); ?></label>
							<label style="display:block;margin-bottom:4px;"><input type="checkbox" name="ai_generate_faq" value="1" <?php checked( $settings['ai_generate_faq'], 1 ); ?>> <?php esc_html_e( 'FAQ (for FAQPage schema)', 'arvo-geo' ); ?></label>
							<label style="display:block;"><input type="checkbox" name="ai_generate_keywords" value="1" <?php checked( $settings['ai_generate_keywords'], 1 ); ?>> <?php esc_html_e( 'Keywords (for ai-keywords meta tag)', 'arvo-geo' ); ?></label>
						</td>
					</tr>
					<tr>
						<th><label for="wpgeo-ai-delay"><?php esc_html_e( 'API Delay (seconds)', 'arvo-geo' ); ?></label></th>
						<td>
							<input type="number" id="wpgeo-ai-delay" name="ai_api_delay" value="<?php echo esc_attr( $settings['ai_api_delay'] ); ?>" min="0" max="30" class="small-text">
							<p class="description"><?php esc_html_e( 'Seconds between API calls during bulk generation. Increase if you hit rate limits.', 'arvo-geo' ); ?></p>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save AI Settings', 'arvo-geo' ) ); ?>
			</form>

			<?php if ( $has_key ) : ?>
			<?php // Bulk Generation Tool. ?>
			<h2><?php esc_html_e( 'Bulk Generation', 'arvo-geo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Generate AI content for existing posts that are missing summaries, FAQ, or keywords.', 'arvo-geo' ); ?></p>

			<div style="background:#fff;border:1px solid #ddd;border-radius:8px;padding:20px;margin:16px 0;">
				<div style="display:flex;gap:16px;align-items:end;flex-wrap:wrap;">
					<div>
						<label style="display:block;font-weight:600;margin-bottom:4px;"><?php esc_html_e( 'Post Type', 'arvo-geo' ); ?></label>
						<select id="wpgeo-bulk-post-type">
							<option value="post"><?php esc_html_e( 'Posts', 'arvo-geo' ); ?></option>
							<option value="page"><?php esc_html_e( 'Pages', 'arvo-geo' ); ?></option>
							<?php if ( class_exists( 'WooCommerce' ) ) : ?>
								<option value="product"><?php esc_html_e( 'Products', 'arvo-geo' ); ?></option>
							<?php endif; ?>
						</select>
					</div>
					<div>
						<label style="display:block;margin-bottom:4px;">
							<input type="checkbox" id="wpgeo-bulk-only-empty" checked>
							<?php esc_html_e( 'Only posts without existing data', 'arvo-geo' ); ?>
						</label>
					</div>
					<button type="button" id="wpgeo-bulk-start" class="button button-primary"><?php esc_html_e( 'Start Bulk Generation', 'arvo-geo' ); ?></button>
					<button type="button" id="wpgeo-bulk-stop" class="button" style="display:none;"><?php esc_html_e( 'Stop', 'arvo-geo' ); ?></button>
				</div>

				<?php // Progress. ?>
				<div id="wpgeo-bulk-progress" style="display:none;margin-top:16px;">
					<div style="background:#f0f0f0;border-radius:4px;height:20px;overflow:hidden;margin-bottom:8px;">
						<div id="wpgeo-bulk-bar" style="background:#10a37f;height:100%;width:0%;transition:width 0.3s;border-radius:4px;"></div>
					</div>
					<div id="wpgeo-bulk-status" style="font-size:13px;color:#666;"></div>
				</div>

				<?php // Log. ?>
				<div id="wpgeo-bulk-log" style="display:none;margin-top:16px;max-height:300px;overflow-y:auto;background:#f9f9f9;border:1px solid #eee;border-radius:4px;padding:10px;font-family:monospace;font-size:12px;"></div>
			</div>
			<?php endif; ?>

			<?php // Recent Generation Log. ?>
			<?php if ( ! empty( $log ) ) : ?>
			<h2><?php esc_html_e( 'Recent Generations', 'arvo-geo' ); ?></h2>
			<table class="widefat striped" style="max-width:800px;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Post', 'arvo-geo' ); ?></th>
						<th><?php esc_html_e( 'Type', 'arvo-geo' ); ?></th>
						<th><?php esc_html_e( 'Status', 'arvo-geo' ); ?></th>
						<th><?php esc_html_e( 'Time', 'arvo-geo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( array_slice( $log, 0, 20 ) as $entry ) : ?>
					<tr>
						<td><?php echo esc_html( $entry['title'] ); ?></td>
						<td><?php echo esc_html( $entry['type'] ); ?></td>
						<td>
							<?php if ( $entry['success'] ) : ?>
								<span style="color:#00a32a;">&#10004;</span>
							<?php else : ?>
								<span style="color:#d63638;">&#10006; <?php echo esc_html( $entry['error'] ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $entry['timestamp'] ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render the llms.txt page.
	 */
	public function render_llms_txt_page() {
		WPGEO_Llms_Txt::render_page();
	}

	/**
	 * Render the robots/crawlers page.
	 */
	public function render_robots_page() {
		WPGEO_Robots::render_page();
	}

	/**
	 * Render the access control page.
	 */
	public function render_access_control_page() {
		WPGEO_Access_Control::render_page();
	}

	/**
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			// Module toggles.
			'enable_schema'           => 1,
			'enable_llms_txt'         => 1,
			'enable_meta_tags'        => 1,
			'enable_robots_hints'     => 1,
			'enable_content_analysis' => 1,
			'enable_tracker'          => 1,
			'freshness_signal'        => 1,

			// Schema.
			'schema_types'            => array( 'Article', 'FAQPage', 'HowTo', 'Organization' ),

			// llms.txt.
			'llms_txt_auto'           => 1,
			'llms_txt_max_posts'      => 50,
			'llms_txt_post_types'     => array( 'post', 'page' ),

			// Crawlers — allow all by default.
			'ai_crawlers_allow'       => array(
				'GPTBot', 'OAI-SearchBot', 'ChatGPT-User',
				'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
				'PerplexityBot', 'Perplexity-User',
				'Google-Extended', 'Applebot-Extended',
				'Amazonbot', 'Meta-ExternalAgent',
				'CCBot', 'Bytespider', 'cohere-ai', 'DeepSeekBot',
			),
			'ai_crawlers_block'       => array(),

			// Site identity.
			'site_description'        => '',
			'site_entity_type'        => 'Organization',

			// Tracker.
			'tracker_retention_days'           => 90,
			'tracker_aggregate_retention_days' => 365,

			// Access control.
			'access_mode'             => 'allow_all',
			'block_response'          => '403',
			'blocked_crawlers_active' => array(),
			'block_message'           => 'This content is not available for AI training or indexing.',
			'blocked_post_types'      => array(),
			'blocked_post_type_modes' => array(),

			// AI Generation (OpenRouter).
			'openrouter_api_key'      => '',
			'ai_generation_model'     => 'openai/gpt-oss-20b:free',
			'ai_auto_generate'        => 0,
			'ai_generate_summary'     => 1,
			'ai_generate_faq'         => 1,
			'ai_generate_keywords'    => 1,
			'ai_api_delay'            => 2,
			'ai_max_retries'          => 3,

			// Robots.txt.
			'auto_modify_robots'      => 0,
		);
	}

	/**
	 * Get plugin settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION_NAME, array() );
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Update a specific setting value.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Setting value.
	 */
	public static function update_setting( $key, $value ) {
		$settings         = self::get_settings();
		$settings[ $key ] = $value;
		update_option( self::OPTION_NAME, $settings );
	}
}

new WPGEO_Settings();
