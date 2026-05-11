<?php
/**
 * Onboarding Wizard class.
 *
 * Zero-friction setup wizard shown on first activation.
 * 4 steps: Welcome → Configure → Pro Dashboard → Done.
 * Guides users through initial plugin configuration.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Onboarding {

	/**
	 * Category-based configuration presets.
	 * Each preset defines optimal settings for a site type.
	 *
	 * @return array
	 */
	public static function get_presets() {
		$base = array(
			'enable_schema'           => 1,
			'enable_llms_txt'         => 1,
			'enable_meta_tags'        => 1,
			'enable_robots_hints'     => 1,
			'enable_content_analysis' => 1,
			'enable_tracker'          => 1,
			'freshness_signal'        => 1,
			'access_mode'             => 'allow_all',
			'auto_modify_robots'      => 0,
			'schema_types'            => array( 'Article', 'FAQPage', 'HowTo', 'Organization' ),
			'llms_txt_max_posts'      => 50,
			'llms_txt_post_types'     => array( 'post', 'page' ),
			'tracker_retention_days'  => 90,
			'site_entity_type'        => 'Organization',
		);

		return array(
			'blog' => array_merge( $base, array(
				'llms_txt_max_posts'  => 100,
				'site_entity_type'    => 'Organization',
				'schema_types'        => array( 'Article', 'FAQPage', 'Organization' ),
			) ),
			'business' => array_merge( $base, array(
				'llms_txt_max_posts'  => 30,
				'site_entity_type'    => 'Organization',
				'schema_types'        => array( 'Article', 'FAQPage', 'Organization' ),
			) ),
			'ecommerce' => array_merge( $base, array(
				'llms_txt_max_posts'  => 80,
				'llms_txt_post_types' => array( 'post', 'page', 'product' ),
				'schema_types'        => array( 'Article', 'FAQPage', 'Organization' ),
				'site_entity_type'    => 'Organization',
			) ),
			'education' => array_merge( $base, array(
				'llms_txt_max_posts'  => 100,
				'site_entity_type'    => 'EducationalOrganization',
				'schema_types'        => array( 'Article', 'FAQPage', 'HowTo', 'Organization' ),
			) ),
			'finance' => array_merge( $base, array(
				'llms_txt_max_posts'  => 50,
				'site_entity_type'    => 'Organization',
				'access_mode'         => 'selective',
				'auto_modify_robots'  => 1,
			) ),
			'government' => array_merge( $base, array(
				'llms_txt_max_posts'  => 50,
				'site_entity_type'    => 'Organization',
				'access_mode'         => 'selective',
				'auto_modify_robots'  => 1,
			) ),
			'health' => array_merge( $base, array(
				'llms_txt_max_posts'  => 60,
				'site_entity_type'    => 'Organization',
				'access_mode'         => 'selective',
				'auto_modify_robots'  => 1,
				'schema_types'        => array( 'Article', 'FAQPage', 'HowTo', 'Organization' ),
			) ),
			'legal' => array_merge( $base, array(
				'llms_txt_max_posts'  => 30,
				'site_entity_type'    => 'Organization',
				'access_mode'         => 'selective',
				'auto_modify_robots'  => 1,
			) ),
			'nonprofit' => array_merge( $base, array(
				'llms_txt_max_posts'  => 50,
				'site_entity_type'    => 'Organization',
			) ),
			'portfolio' => array_merge( $base, array(
				'llms_txt_max_posts'  => 20,
				'site_entity_type'    => 'Person',
				'schema_types'        => array( 'Article', 'Organization' ),
				'enable_content_analysis' => 0,
			) ),
			'saas' => array_merge( $base, array(
				'llms_txt_max_posts'  => 60,
				'site_entity_type'    => 'Organization',
				'schema_types'        => array( 'Article', 'FAQPage', 'HowTo', 'Organization' ),
			) ),
			'travel' => array_merge( $base, array(
				'llms_txt_max_posts'  => 80,
				'site_entity_type'    => 'LocalBusiness',
				'schema_types'        => array( 'Article', 'FAQPage', 'Organization' ),
			) ),
			'other' => $base,
		);
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_redirect' ) );
		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'wp_ajax_wpgeo_onboarding_save', array( $this, 'ajax_save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Redirect to onboarding on first activation.
	 */
	public function maybe_redirect() {
		if ( ! get_transient( 'wpgeo_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'wpgeo_activation_redirect' );

		// Don't redirect on multisite bulk activation, AJAX, or CLI.
		if ( is_network_admin() || wp_doing_ajax() || defined( 'WP_CLI' ) ) {
			return;
		}

		// Don't redirect if already completed.
		if ( get_option( 'wpgeo_onboarding_completed' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wpgeo-onboarding' ) );
		exit;
	}

	/**
	 * Register hidden admin page (not in menu).
	 */
	public function register_page() {
		add_submenu_page(
			null,
			__( 'Arvo GEO Setup', 'arvo-geo' ),
			__( 'Setup', 'arvo-geo' ),
			'manage_options',
			'wpgeo-onboarding',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue assets only on the onboarding page.
	 *
	 * @param string $hook_suffix Page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'admin_page_wpgeo-onboarding' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'wpgeo-admin',
			WPGEO_PLUGIN_URL . 'admin/css/admin.css',
			array(),
			WPGEO_VERSION
		);

		wp_enqueue_style(
			'wpgeo-onboarding',
			WPGEO_PLUGIN_URL . 'admin/css/onboarding.css',
			array(),
			WPGEO_VERSION
		);

		wp_enqueue_script(
			'wpgeo-onboarding',
			WPGEO_PLUGIN_URL . 'admin/js/onboarding.js',
			array(),
			WPGEO_VERSION,
			true
		);

		wp_localize_script( 'wpgeo-onboarding', 'wpgeoOnboarding', array(
			'presets'      => self::get_presets(),
			'presetLabels' => array(
				'access_mode'             => array(
					'allow_all' => __( 'All AI crawlers allowed', 'arvo-geo' ),
					'selective' => __( 'Training crawlers blocked by default', 'arvo-geo' ),
				),
				'auto_modify_robots'      => array(
					'1' => __( 'Auto-modify robots.txt enabled', 'arvo-geo' ),
				),
				/* translators: %s is the entity type name (e.g. "Blog", "Business"). */
				'site_entity_type'        => __( 'Entity type: %s', 'arvo-geo' ),
				/* translators: %d is the maximum number of URLs in the llms.txt file. */
				'llms_txt_max_posts'      => __( 'llms.txt: up to %d URLs', 'arvo-geo' ),
				'enable_content_analysis' => array(
					'0' => __( 'Content analysis: off (not needed for this type)', 'arvo-geo' ),
				),
			),
			'ajax_url'     => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'wpgeo_onboarding' ),
			'i18n'         => array(
				'settings_optimized' => __( 'Settings optimized for your category:', 'arvo-geo' ),
				'valid_key'          => __( 'Valid key format', 'arvo-geo' ),
				'invalid_key'        => __( 'Key should start with sk-or-v1- followed by 64 characters', 'arvo-geo' ),
				'enter_key'          => __( 'Please enter your API key, or click Skip to continue without one.', 'arvo-geo' ),
			),
		) );
	}

	/**
	 * Render the onboarding wizard page.
	 */
	public function render_page() {
		$settings   = WPGEO_Settings::get_settings();
		$seo_plugin = WPGEO_Settings::detect_seo_plugin();
		$seo_name   = $seo_plugin ? ucfirst( str_replace( '_', ' ', $seo_plugin ) ) : '';
		$post_count = (int) wp_count_posts()->publish;
		$has_woo    = class_exists( 'WooCommerce' );

		$categories = array(
			'blog'       => __( 'Blog', 'arvo-geo' ),
			'business'   => __( 'Business', 'arvo-geo' ),
			'ecommerce'  => __( 'E-Commerce', 'arvo-geo' ),
			'education'  => __( 'Education', 'arvo-geo' ),
			'finance'    => __( 'Finance', 'arvo-geo' ),
			'government' => __( 'Government', 'arvo-geo' ),
			'health'     => __( 'Health', 'arvo-geo' ),
			'legal'      => __( 'Legal', 'arvo-geo' ),
			'nonprofit'  => __( 'Nonprofit', 'arvo-geo' ),
			'portfolio'  => __( 'Portfolio', 'arvo-geo' ),
			'saas'       => __( 'SaaS', 'arvo-geo' ),
			'travel'     => __( 'Travel', 'arvo-geo' ),
			'other'      => __( 'Other', 'arvo-geo' ),
		);
		?>
		<div class="wpgeo-onboarding">
			<!-- Progress -->
			<div class="wpgeo-progress">
				<div class="wpgeo-progress-step active" data-step="1"></div>
				<div class="wpgeo-progress-step" data-step="2"></div>
				<div class="wpgeo-progress-step" data-step="3"></div>
				<div class="wpgeo-progress-step" data-step="4"></div>
			</div>

			<!-- STEP 1: Welcome -->
			<div class="wpgeo-step visible" data-step="1">
				<div class="wpgeo-ob-card">
					<div style="text-align:center;margin-bottom:20px;">
						<img src="<?php echo esc_url( WPGEO_PLUGIN_URL . 'assets/wizard/step-1-welcome.jpeg' ); ?>" alt="" style="width:100%;height:auto;border-radius:8px;" />
					</div>
					<h1><?php esc_html_e( 'Welcome to Arvo GEO', 'arvo-geo' ); ?></h1>
					<p class="wpgeo-subtitle"><?php esc_html_e( 'Optimize your site for AI search engines in 2 minutes.', 'arvo-geo' ); ?></p>

					<?php if ( $seo_plugin ) : ?>
						<div class="wpgeo-detected">&#10004; <?php echo esc_html( $seo_name ); ?> <?php esc_html_e( 'detected — zero conflicts guaranteed', 'arvo-geo' ); ?></div><br>
					<?php endif; ?>
					<?php if ( $has_woo ) : ?>
						<div class="wpgeo-detected">&#10004; <?php esc_html_e( 'WooCommerce detected — product optimization enabled', 'arvo-geo' ); ?></div><br>
					<?php endif; ?>
					<?php if ( $post_count > 0 ) : ?>
						<?php // translators: %d is the number of published posts. ?>
							<div class="wpgeo-detected">&#10004; <?php echo esc_html( sprintf( __( '%d published posts ready to optimize', 'arvo-geo' ), $post_count ) ); ?></div>
					<?php endif; ?>

					<h3 style="margin-top:24px;"><?php esc_html_e( 'What best describes your site?', 'arvo-geo' ); ?></h3>
					<div class="wpgeo-category-grid">
						<?php foreach ( $categories as $val => $label ) : ?>
							<div class="wpgeo-cat-btn" data-value="<?php echo esc_attr( $val ); ?>"><?php echo esc_html( $label ); ?></div>
						<?php endforeach; ?>
					</div>

					<div class="wpgeo-ob-actions">
						<span></span>
						<button type="button" class="wpgeo-btn-primary wpgeo-next" disabled data-next="2"><?php esc_html_e( 'Continue', 'arvo-geo' ); ?> &rarr;</button>
					</div>
				</div>
			</div>

			<!-- STEP 2: Configure -->
			<div class="wpgeo-step" data-step="2">
				<div class="wpgeo-ob-card">
					<div style="text-align:center;margin-bottom:20px;">
						<img src="<?php echo esc_url( WPGEO_PLUGIN_URL . 'assets/wizard/step-2-configure.jpeg' ); ?>" alt="" style="width:100%;height:auto;border-radius:8px;" />
					</div>
					<h2><?php esc_html_e( 'Choose your setup mode', 'arvo-geo' ); ?></h2>
					<p style="color:#666;font-size:14px;"><?php esc_html_e( 'You can always change these settings later.', 'arvo-geo' ); ?></p>

					<div class="wpgeo-mode-grid">
						<div class="wpgeo-mode-card selected" data-mode="simple">
							<div class="wpgeo-mode-icon">&#9889;</div>
							<h3><?php esc_html_e( 'Simple', 'arvo-geo' ); ?></h3>
							<p><?php esc_html_e( 'Optimized for your site category. Best for most sites.', 'arvo-geo' ); ?></p>
						</div>
						<div class="wpgeo-mode-card" data-mode="expert">
							<div class="wpgeo-mode-icon">&#9881;</div>
							<h3><?php esc_html_e( 'Expert', 'arvo-geo' ); ?></h3>
							<p><?php esc_html_e( 'Choose which modules to enable. For advanced users.', 'arvo-geo' ); ?></p>
						</div>
					</div>

					<!-- Simple mode: preset summary (updates dynamically based on category) -->
					<div id="wpgeo-preset-summary" class="wpgeo-ob-card" style="background:#f0f6fc;border-color:#2271b1;display:none;margin-top:0;padding:16px 20px;">
						<strong style="font-size:13px;color:#2271b1;" id="wpgeo-preset-title"></strong>
						<ul id="wpgeo-preset-list" style="margin:8px 0 0;padding-left:18px;font-size:13px;color:#333;line-height:1.8;"></ul>
					</div>

					<!-- Expert toggles -->
					<div class="wpgeo-expert-panel" id="wpgeo-expert-panel">
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'AI Crawler Tracker', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Monitor which AI bots visit your site', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_tracker" checked></label>
						</div>
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'Schema JSON-LD', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Generate AI-optimized structured data', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_schema" checked></label>
						</div>
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'AI Meta Tags', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Add ai-* meta tags for AI comprehension', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_meta" checked></label>
						</div>
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'llms.txt Generator', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Help AI understand your site structure', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_llms" checked></label>
						</div>
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'GEO Content Analysis', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Score content AI readiness in the editor', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_analysis" checked></label>
						</div>
						<div class="wpgeo-toggle-row">
							<div>
								<div class="wpgeo-toggle-label"><?php esc_html_e( 'Robots.txt Suggestions', 'arvo-geo' ); ?></div>
								<div class="wpgeo-toggle-desc"><?php esc_html_e( 'Get AI crawler rules for robots.txt', 'arvo-geo' ); ?></div>
							</div>
							<label><input type="checkbox" name="wpgeo_ob_robots" checked></label>
						</div>
					</div>

					<div class="wpgeo-ob-actions">
						<button type="button" class="wpgeo-btn-secondary wpgeo-prev" data-prev="1">&larr; <?php esc_html_e( 'Back', 'arvo-geo' ); ?></button>
						<button type="button" class="wpgeo-btn-primary wpgeo-next" data-next="3"><?php esc_html_e( 'Continue', 'arvo-geo' ); ?> &rarr;</button>
					</div>
				</div>
			</div>

			<!-- STEP 3: API Key (Optional) -->
			<div class="wpgeo-step" data-step="3">
				<div class="wpgeo-ob-card">
					<div style="text-align:center;margin-bottom:20px;">
						<img src="<?php echo esc_url( WPGEO_PLUGIN_URL . 'assets/wizard/step-3-apikey.jpeg' ); ?>" alt="" style="width:100%;height:auto;border-radius:8px;" />
					</div>
					<h2><?php esc_html_e( 'Connect AI Generation (Optional)', 'arvo-geo' ); ?></h2>
					<p style="color:#666;font-size:14px;">
						<?php esc_html_e( 'An OpenRouter API key enables AI-powered content suggestions. You can skip this and add it later in Settings.', 'arvo-geo' ); ?>
					</p>

					<!-- Tutorial -->
					<div style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;padding:16px 20px;margin:16px 0;font-size:13px;line-height:1.8;">
						<strong style="font-size:14px;"><?php esc_html_e( 'How to get a free API key:', 'arvo-geo' ); ?></strong>
						<ol style="margin:8px 0 0;padding-left:20px;color:#374151;">
							<li><?php printf(
								/* translators: %s: link to openrouter.ai */
								esc_html__( 'Go to %s and create a free account', 'arvo-geo' ),
								'<a href="https://openrouter.ai" target="_blank" rel="noopener">openrouter.ai</a>'
							); ?></li>
							<li><?php esc_html_e( 'Click "Keys" in the left sidebar', 'arvo-geo' ); ?></li>
							<li><?php esc_html_e( 'Click "Create Key", give it a name (e.g. "Arvo GEO")', 'arvo-geo' ); ?></li>
							<li><?php esc_html_e( 'Copy the key (starts with sk-or-v1-) and paste it below', 'arvo-geo' ); ?></li>
						</ol>
						<p style="margin:8px 0 0;color:#6b7280;font-size:12px;">
							<?php esc_html_e( 'Free tier includes limited usage of many AI models. Your key is encrypted and never leaves your server.', 'arvo-geo' ); ?>
						</p>
					</div>

					<!-- Input -->
					<div style="margin:20px 0;">
						<label for="wpgeo-api-key" style="display:block;font-size:13px;font-weight:600;margin-bottom:6px;">
							<?php esc_html_e( 'OpenRouter API Key', 'arvo-geo' ); ?>
						</label>
						<input type="text" id="wpgeo-api-key" name="wpgeo_api_key"
							   placeholder="sk-or-v1-..."
							   autocomplete="off" spellcheck="false"
							   style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;font-family:monospace;" />
						<div id="wpgeo-api-key-feedback" style="margin-top:6px;font-size:12px;min-height:18px;"></div>
					</div>

					<div class="wpgeo-ob-actions">
						<button type="button" class="wpgeo-btn-secondary wpgeo-prev" data-prev="2">&larr; <?php esc_html_e( 'Back', 'arvo-geo' ); ?></button>
						<div>
							<button type="button" class="wpgeo-btn-secondary wpgeo-skip-api"><?php esc_html_e( 'Skip', 'arvo-geo' ); ?></button>
							<button type="button" class="wpgeo-btn-primary wpgeo-save-api"><?php esc_html_e( 'Save & Continue', 'arvo-geo' ); ?> &rarr;</button>
						</div>
					</div>
				</div>
			</div>

			<!-- STEP 4: Done -->
			<div class="wpgeo-step" data-step="4">
				<div class="wpgeo-ob-card wpgeo-done">
					<div style="margin-bottom:16px;">
						<img src="<?php echo esc_url( WPGEO_PLUGIN_URL . 'assets/wizard/step-4-done.jpeg' ); ?>" alt="" style="width:100%;height:auto;border-radius:8px;" />
					</div>
					<h2 id="wpgeo-done-title"><?php esc_html_e( 'You\'re all set!', 'arvo-geo' ); ?></h2>
					<p id="wpgeo-done-desc"><?php esc_html_e( 'Arvo GEO is now optimizing your site for AI search engines.', 'arvo-geo' ); ?></p>
					<div class="wpgeo-done-links">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=arvo-geo' ) ); ?>" class="wpgeo-btn-primary"><?php esc_html_e( 'Go to Dashboard', 'arvo-geo' ); ?></a>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wpgeo-settings' ) ); ?>" style="background:#f0f0f1;color:#1d2327;"><?php esc_html_e( 'Settings', 'arvo-geo' ); ?></a>
					</div>
				</div>
			</div>
		</div>

		<?php
	}

	/**
	 * AJAX handler for saving onboarding data.
	 */
	public function ajax_save() {
		check_ajax_referer( 'wpgeo_onboarding', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}

		$step = isset( $_POST['step'] ) ? sanitize_text_field( wp_unslash( $_POST['step'] ) ) : '';

		if ( 'complete' === $step ) {
			$settings = WPGEO_Settings::get_settings();
			$raw_modules = isset( $_POST['modules'] ) ? wp_unslash( $_POST['modules'] ) : '{}'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded and validated below.
			$modules     = json_decode( $raw_modules, true );
			if ( ! is_array( $modules ) ) {
				$modules = array();
			}

			// Apply preset or manual module toggles.
			if ( is_array( $modules ) && ! empty( $modules['preset'] ) ) {
				// Simple mode: apply full category preset.
				$preset_key = sanitize_text_field( $modules['preset'] );
				$presets     = self::get_presets();
				if ( isset( $presets[ $preset_key ] ) ) {
					foreach ( $presets[ $preset_key ] as $key => $value ) {
						$settings[ $key ] = $value;
					}
				}
			} elseif ( is_array( $modules ) ) {
				// Expert mode: apply individual toggles.
				$map = array(
					'tracker'  => 'enable_tracker',
					'schema'   => 'enable_schema',
					'meta'     => 'enable_meta_tags',
					'llms'     => 'enable_llms_txt',
					'analysis' => 'enable_content_analysis',
					'robots'   => 'enable_robots_hints',
				);
				foreach ( $map as $key => $setting_key ) {
					$settings[ $setting_key ] = isset( $modules[ $key ] ) ? absint( $modules[ $key ] ) : 1;
				}
			}

			update_option( WPGEO_Settings::OPTION_NAME, $settings );

			// Save API key if provided.
			if ( ! empty( $_POST['api_key'] ) ) {
				$api_key = sanitize_text_field( wp_unslash( $_POST['api_key'] ) );
				if ( strlen( $api_key ) >= 10 ) {
					WPGEO_AI_Generator::save_api_key( $api_key );
					$settings['openrouter_api_key'] = '••••••••';
					update_option( WPGEO_Settings::OPTION_NAME, $settings );
				}
			}

			// Mark onboarding completed.
			update_option( 'wpgeo_onboarding_completed', 1 );

			wp_send_json_success();
		}

		wp_send_json_error();
	}
}

new WPGEO_Onboarding();
