<?php
/**
 * Access Control class.
 *
 * Five-layer AI crawler access control: per-post override, URL patterns,
 * taxonomy rules, post type rules, and site-wide mode.
 * Four response types: 403, 401, noindex_meta, content_placeholder.
 * Shortcodes: [wpgeo_noai] and [wpgeo_aionly].
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Access_Control {

	/**
	 * Whether the current request is from an AI crawler.
	 *
	 * @var bool|null
	 */
	private $is_ai_crawler = null;

	/**
	 * Detected crawler name for current request.
	 *
	 * @var string
	 */
	private $crawler_name = '';

	/**
	 * Detected crawler type for current request.
	 *
	 * @var string
	 */
	private $crawler_type = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'enforce' ), 1 );
		add_filter( 'the_content', array( $this, 'filter_content' ), 999 );
		add_shortcode( 'wpgeo_noai', array( $this, 'shortcode_noai' ) );
		add_shortcode( 'wpgeo_aionly', array( $this, 'shortcode_aionly' ) );
		add_action( 'admin_init', array( $this, 'handle_save' ) );
	}

	/**
	 * Detect if current request is from an AI crawler.
	 *
	 * @return bool
	 */
	private function detect_crawler() {
		if ( null !== $this->is_ai_crawler ) {
			return $this->is_ai_crawler;
		}

		$this->is_ai_crawler = false;

		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return false;
		}

		$ua         = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		$crawler_map = WPGEO_Tracker::get_effective_crawler_map();

		foreach ( $crawler_map as $name => $info ) {
			if ( false !== strpos( $ua, $name ) ) {
				$this->is_ai_crawler = true;
				$this->crawler_name  = $name;
				$this->crawler_type  = $info[1];
				return true;
			}
		}

		return false;
	}

	/**
	 * Enforce access control on template_redirect (priority 1).
	 */
	public function enforce() {
		if ( ! $this->detect_crawler() ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		$decision = $this->evaluate_hierarchy( $settings );

		if ( 'block' !== $decision['action'] ) {
			return;
		}

		// Update tracker buffer with block info.
		$this->log_block( $decision['rule'] );

		$response = $settings['block_response'];
		$message  = $settings['block_message'];

		switch ( $response ) {
			case '401':
				status_header( 401 );
				header( 'Content-Type: text/plain; charset=utf-8' );
				echo esc_html( $message );
				exit;

			case 'noindex_meta':
				add_action( 'wp_head', function() {
					echo '<meta name="robots" content="noai, noimageai">' . "\n";
				}, 1 );
				return;

			case 'content_placeholder':
				add_filter( 'the_content', function() use ( $message ) {
					return '<p>' . esc_html( $message ) . '</p>';
				}, 9999 );
				return;

			case '403':
			default:
				status_header( 403 );
				header( 'Content-Type: text/plain; charset=utf-8' );
				echo esc_html( $message );
				exit;
		}
	}

	/**
	 * Evaluate the 5-layer access control hierarchy.
	 * First match wins.
	 *
	 * @param array $settings Plugin settings.
	 * @return array Decision with 'action' and 'rule' keys.
	 */
	private function evaluate_hierarchy( $settings ) {
		// Layer 1: Per-post override.
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$access = get_post_meta( $post->ID, '_wpgeo_ai_access', true );
			if ( 'allow' === $access ) {
				return array( 'action' => 'allow', 'rule' => 'per_post_allow' );
			}
			if ( 'block_training' === $access && 'training' === $this->crawler_type ) {
				return array( 'action' => 'block', 'rule' => 'per_post_block_training' );
			}
			if ( 'block_search' === $access && 'search' === $this->crawler_type ) {
				return array( 'action' => 'block', 'rule' => 'per_post_block_search' );
			}
			if ( 'block' === $access ) {
				$scope = get_post_meta( $post->ID, '_wpgeo_block_scope', true );
				$specific = get_post_meta( $post->ID, '_wpgeo_block_crawlers', true );

				if ( $this->matches_scope( $scope, $specific ) ) {
					return array( 'action' => 'block', 'rule' => 'per_post_block' );
				}
			}
		}

		// Layer 2: URL pattern rules.
		$url_path = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$rules    = get_option( 'wpgeo_access_rules', array() );
		if ( is_array( $rules ) ) {
			foreach ( $rules as $rule ) {
				if ( empty( $rule['pattern'] ) ) {
					continue;
				}
				if ( $this->url_matches_pattern( $url_path, $rule['pattern'] ) ) {
					$action = isset( $rule['action'] ) ? $rule['action'] : 'block';
					if ( 'allow' === $action ) {
						return array( 'action' => 'allow', 'rule' => 'url_pattern_allow' );
					}
					if ( $this->matches_crawler_scope( $rule ) ) {
						return array( 'action' => 'block', 'rule' => 'url_pattern:' . $rule['pattern'] );
					}
				}
			}
		}

		// Layer 3: Taxonomy rules.
		if ( $post instanceof WP_Post ) {
			$blocked_terms = get_option( 'wpgeo_blocked_terms', array() );
			if ( is_array( $blocked_terms ) ) {
				foreach ( $blocked_terms as $bt ) {
					if ( has_term( (int) $bt['term_id'], $bt['taxonomy'], $post->ID ) ) {
						return array( 'action' => 'block', 'rule' => 'taxonomy:' . $bt['taxonomy'] . ':' . $bt['term_id'] );
					}
				}
			}
		}

		// Layer 4: Post type rules (with type-specific blocking).
		if ( $post instanceof WP_Post ) {
			$pt_modes = $settings['blocked_post_type_modes'] ?? array();
			$pt_mode  = $pt_modes[ $post->post_type ] ?? 'allow';
			if ( 'block' === $pt_mode ) {
				return array( 'action' => 'block', 'rule' => 'post_type:' . $post->post_type );
			}
			if ( 'block_training' === $pt_mode && 'training' === $this->crawler_type ) {
				return array( 'action' => 'block', 'rule' => 'post_type_training:' . $post->post_type );
			}
			if ( 'block_search' === $pt_mode && 'search' === $this->crawler_type ) {
				return array( 'action' => 'block', 'rule' => 'post_type_search:' . $post->post_type );
			}
			// Legacy fallback.
			$blocked_types = $settings['blocked_post_types'] ?? array();
			if ( in_array( $post->post_type, $blocked_types, true ) && ! isset( $pt_modes[ $post->post_type ] ) ) {
				return array( 'action' => 'block', 'rule' => 'post_type:' . $post->post_type );
			}
		}

		// Layer 5: Site-wide mode.
		$mode = $settings['access_mode'];
		if ( 'block_all' === $mode ) {
			return array( 'action' => 'block', 'rule' => 'site_wide_block_all' );
		}
		if ( 'selective' === $mode ) {
			$blocked = $settings['blocked_crawlers_active'];
			if ( in_array( $this->crawler_name, $blocked, true ) ) {
				return array( 'action' => 'block', 'rule' => 'site_wide_selective:' . $this->crawler_name );
			}
		}

		return array( 'action' => 'allow', 'rule' => 'default_allow' );
	}

	/**
	 * Check if current crawler matches block scope.
	 *
	 * @param mixed $scope    Scope array or empty.
	 * @param mixed $specific Specific crawler names or empty.
	 * @return bool
	 */
	private function matches_scope( $scope, $specific ) {
		// If specific crawlers are set, check those.
		if ( ! empty( $specific ) && is_array( $specific ) ) {
			return in_array( $this->crawler_name, $specific, true );
		}

		// If scope is set, check type.
		if ( ! empty( $scope ) && is_array( $scope ) ) {
			return in_array( $this->crawler_type, $scope, true );
		}

		// No scope restriction — block all.
		return true;
	}

	/**
	 * Check if URL matches a pattern (supports * wildcard).
	 *
	 * @param string $url     Current URL path.
	 * @param string $pattern Pattern with * wildcards.
	 * @return bool
	 */
	private function url_matches_pattern( $url, $pattern ) {
		$regex = '#^' . str_replace( '\*', '.*', preg_quote( $pattern, '#' ) ) . '$#i';
		return (bool) preg_match( $regex, $url );
	}

	/**
	 * Check if crawler matches a rule's crawler_scope.
	 *
	 * @param array $rule URL pattern rule.
	 * @return bool
	 */
	private function matches_crawler_scope( $rule ) {
		if ( ! isset( $rule['crawler_scope'] ) || 'all' === $rule['crawler_scope'] ) {
			return true;
		}
		if ( is_array( $rule['crawler_scope'] ) ) {
			return in_array( $this->crawler_name, $rule['crawler_scope'], true );
		}
		return $this->crawler_type === $rule['crawler_scope'];
	}

	/**
	 * Log a block event by updating the tracker's hit buffer directly.
	 *
	 * @param string $rule Block rule description.
	 */
	private function log_block( $rule ) {
		// Update the last entry in the tracker's hit buffer.
		$buffer = &WPGEO_Tracker::$hit_buffer;
		if ( ! empty( $buffer ) ) {
			$last_key = array_key_last( $buffer );
			$buffer[ $last_key ]['was_blocked'] = 1;
			$buffer[ $last_key ]['block_rule']  = $rule;
		}
	}

	/**
	 * Filter content for shortcodes on AI crawler requests.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function filter_content( $content ) {
		$is_crawler = $this->detect_crawler();

		if ( $is_crawler ) {
			// Remove wpgeo_noai content for crawlers.
			$content = preg_replace(
				'/\[wpgeo_noai\](.*?)\[\/wpgeo_noai\]/s',
				'<!-- content hidden from AI -->',
				$content
			);
		} else {
			// Hide wpgeo_aionly content for humans via CSS.
			$content = preg_replace(
				'/\[wpgeo_aionly\](.*?)\[\/wpgeo_aionly\]/s',
				'<div class="wpgeo-aionly" style="display:none;">$1</div>',
				$content
			);
		}

		// Also handle CSS class-based hiding (using DOM parsing to avoid regex backtracking).
		if ( $is_crawler && false !== strpos( $content, 'wpgeo-noai' ) ) {
			$content = preg_replace(
				'/<([a-z]{1,10})\b([^>]{0,500}class="[^"]{0,200}wpgeo-noai[^"]{0,200}"[^>]{0,500})>([\s\S]{0,10000}?)<\/\1>/i',
				'<!-- content hidden from AI -->',
				$content
			);
		}

		return $content;
	}

	/**
	 * Shortcode: [wpgeo_noai] — content hidden from AI crawlers.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function shortcode_noai( $atts, $content = '' ) {
		if ( $this->detect_crawler() ) {
			return '<!-- content hidden from AI -->';
		}
		return do_shortcode( $content );
	}

	/**
	 * Shortcode: [wpgeo_aionly] — content visible only to AI crawlers.
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function shortcode_aionly( $atts, $content = '' ) {
		if ( $this->detect_crawler() ) {
			return do_shortcode( $content );
		}
		return '<div class="wpgeo-aionly" style="display:none;">' . do_shortcode( $content ) . '</div>';
	}

	/**
	 * Handle access control settings save.
	 */
	public function handle_save() {
		if ( ! isset( $_POST['wpgeo_access_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpgeo_access_nonce'] ) ), 'wpgeo_save_access' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();

		// Access mode.
		if ( isset( $_POST['access_mode'] ) ) {
			$settings['access_mode'] = sanitize_text_field( wp_unslash( $_POST['access_mode'] ) );
		}

		// Block response type.
		if ( isset( $_POST['block_response'] ) ) {
			$settings['block_response'] = sanitize_text_field( wp_unslash( $_POST['block_response'] ) );
		}

		// Block message.
		if ( isset( $_POST['block_message'] ) ) {
			$settings['block_message'] = sanitize_textarea_field( wp_unslash( $_POST['block_message'] ) );
		}

		// Blocked crawlers (selective mode).
		if ( isset( $_POST['blocked_crawlers_active'] ) && is_array( $_POST['blocked_crawlers_active'] ) ) {
			$settings['blocked_crawlers_active'] = array_map( 'sanitize_text_field', wp_unslash( $_POST['blocked_crawlers_active'] ) );
		} else {
			$settings['blocked_crawlers_active'] = array();
		}

		// Post type block modes.
		$valid_modes = array( 'allow', 'block_training', 'block_search', 'block' );
		$pt_modes    = array();
		$blocked_pts = array();
		if ( isset( $_POST['pt_block_mode'] ) && is_array( $_POST['pt_block_mode'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via array_map( 'sanitize_text_field', ... ).
			$pt_block_modes = array_map( 'sanitize_text_field', wp_unslash( $_POST['pt_block_mode'] ) );
			foreach ( $pt_block_modes as $pt_name => $mode ) {
				$pt_name = sanitize_key( $pt_name );
				if ( in_array( $mode, $valid_modes, true ) ) {
					$pt_modes[ $pt_name ] = $mode;
					if ( 'block' === $mode ) {
						$blocked_pts[] = $pt_name;
					}
				}
			}
		}
		$settings['blocked_post_type_modes'] = $pt_modes;
		$settings['blocked_post_types']      = $blocked_pts;

		update_option( WPGEO_Settings::OPTION_NAME, $settings );

		// URL pattern rules.
		$rules = array();
		if ( isset( $_POST['rule_pattern'] ) && is_array( $_POST['rule_pattern'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via array_map( 'sanitize_text_field', ... ).
			$rule_patterns = array_map( 'sanitize_text_field', wp_unslash( $_POST['rule_pattern'] ) );
			foreach ( $rule_patterns as $i => $pattern ) {
				$pattern = sanitize_text_field( $pattern );
				if ( empty( $pattern ) ) {
					continue;
				}
				$rules[] = array(
					'pattern'       => $pattern,
					'action'        => isset( $_POST['rule_action'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['rule_action'][ $i ] ) ) : 'block',
					'crawler_scope' => isset( $_POST['rule_scope'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['rule_scope'][ $i ] ) ) : 'all',
				);
			}
		}
		update_option( 'wpgeo_access_rules', $rules );

		add_settings_error( 'wpgeo_access', 'access_updated', __( 'Access control settings saved.', 'arvo-geo' ), 'updated' );
	}

	/**
	 * Render the Access Control admin page.
	 */
	public static function render_page() {
		$settings    = WPGEO_Settings::get_settings();
		$rules       = get_option( 'wpgeo_access_rules', array() );
		$crawlers    = WPGEO_Robots::$crawlers;
		$post_types  = get_post_types( array( 'public' => true ), 'objects' );
		$modes       = array(
			'allow_all' => __( 'Allow All (default)', 'arvo-geo' ),
			'block_all' => __( 'Block All AI Crawlers', 'arvo-geo' ),
			'selective' => __( 'Selective (block checked crawlers)', 'arvo-geo' ),
		);
		$responses   = array(
			'403'                 => __( '403 Forbidden', 'arvo-geo' ),
			'401'                 => __( '401 Unauthorized', 'arvo-geo' ),
			'noindex_meta'        => __( 'Serve page + noai meta tag', 'arvo-geo' ),
			'content_placeholder' => __( 'Serve page + replace content', 'arvo-geo' ),
		);

		// Group crawlers by type.
		$grouped = array( 'search' => array(), 'training' => array(), 'user' => array() );
		foreach ( $crawlers as $name => $info ) {
			$type = $info['type'] ?? 'training';
			if ( isset( $grouped[ $type ] ) ) {
				$grouped[ $type ][ $name ] = $info;
			}
		}

		// Post type block modes.
		$pt_block_modes = $settings['blocked_post_type_modes'] ?? array();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arvo GEO — AI Access Control', 'arvo-geo' ); ?></h1>
			<?php settings_errors( 'wpgeo_access' ); ?>

			<?php // Info box explaining crawler types. ?>
			<div class="wpgeo-info-box wpgeo-info-box--blue">
				<div class="wpgeo-info-box__icon">&#9432;</div>
				<div>
					<strong><?php esc_html_e( 'Understanding AI Crawler Types', 'arvo-geo' ); ?></strong><br>
					<span class="wpgeo-badge wpgeo-badge--search"><?php esc_html_e( 'Search', 'arvo-geo' ); ?></span>
					<?php esc_html_e( 'Used by AI search engines (ChatGPT search, Perplexity, Amazon) to answer user queries in real time. Blocking them means your content won\'t appear in AI search results.', 'arvo-geo' ); ?>
					<br>
					<span class="wpgeo-badge wpgeo-badge--training"><?php esc_html_e( 'Training', 'arvo-geo' ); ?></span>
					<?php esc_html_e( 'Used to download content for AI model training. Blocking them prevents your content from being used to train future models, but doesn\'t affect search visibility.', 'arvo-geo' ); ?>
					<br>
					<span class="wpgeo-badge wpgeo-badge--user"><?php esc_html_e( 'User', 'arvo-geo' ); ?></span>
					<?php esc_html_e( 'Triggered when a user explicitly asks an AI to visit a specific URL (e.g. "summarize this page"). Blocking is generally not recommended.', 'arvo-geo' ); ?>
				</div>
			</div>

			<form method="post" action="">
				<?php wp_nonce_field( 'wpgeo_save_access', 'wpgeo_access_nonce' ); ?>

				<h2><?php esc_html_e( 'Site-Wide Mode', 'arvo-geo' ); ?></h2>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'Access Mode', 'arvo-geo' ); ?></th>
						<td>
							<?php foreach ( $modes as $val => $label ) : ?>
								<label style="display:block;margin-bottom:6px;">
									<input type="radio" name="access_mode" value="<?php echo esc_attr( $val ); ?>" <?php checked( $settings['access_mode'], $val ); ?>>
									<?php echo esc_html( $label ); ?>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Response Type', 'arvo-geo' ); ?></th>
						<td>
							<select name="block_response">
								<?php foreach ( $responses as $val => $label ) : ?>
									<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $settings['block_response'], $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Block Message', 'arvo-geo' ); ?></th>
						<td><textarea name="block_message" rows="2" class="large-text"><?php echo esc_textarea( $settings['block_message'] ); ?></textarea></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Selective Blocking — Crawlers', 'arvo-geo' ); ?></h2>
				<p class="description" style="margin-bottom:16px;"><?php esc_html_e( 'Used when mode is "Selective". Checked crawlers will be blocked.', 'arvo-geo' ); ?></p>

				<?php
				$type_labels = array(
					'search'   => array(
						'title' => __( 'Search Crawlers', 'arvo-geo' ),
						'desc'  => __( 'These crawlers fetch your content to answer user queries in AI search engines. Blocking = invisible in AI search results.', 'arvo-geo' ),
					),
					'training' => array(
						'title' => __( 'Training Crawlers', 'arvo-geo' ),
						'desc'  => __( 'These crawlers download content to train AI models. Blocking = your content won\'t be used for future model training.', 'arvo-geo' ),
					),
					'user'     => array(
						'title' => __( 'User Agents', 'arvo-geo' ),
						'desc'  => __( 'Triggered when a user asks an AI to visit a specific URL. Blocking is generally not recommended.', 'arvo-geo' ),
					),
				);

				foreach ( $grouped as $type => $type_crawlers ) :
					if ( empty( $type_crawlers ) ) { continue; }
				?>
					<div class="wpgeo-type-section wpgeo-type-section--<?php echo esc_attr( $type ); ?>">
						<h4>
							<span class="wpgeo-badge wpgeo-badge--<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $type_labels[ $type ]['title'] ); ?></span>
						</h4>
						<p><?php echo esc_html( $type_labels[ $type ]['desc'] ); ?></p>
						<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px 20px;">
							<?php foreach ( $type_crawlers as $name => $info ) : ?>
								<label style="display:flex;align-items:center;gap:6px;font-size:13px;">
									<input type="checkbox" name="blocked_crawlers_active[]" value="<?php echo esc_attr( $name ); ?>"
										<?php checked( in_array( $name, $settings['blocked_crawlers_active'], true ) ); ?>>
									<span class="wpgeo-company-dot" style="background:var(--wpgeo-color-<?php echo esc_attr( strtolower( str_replace( ' ', '', $info['company'] ) ) ); ?>, var(--wpgeo-color-unknown));"></span>
									<?php echo esc_html( $name ); ?>
									<span style="color:#999;font-size:11px;"><?php echo esc_html( $info['company'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'Post Type Access', 'arvo-geo' ); ?></h2>
				<p class="description" style="margin-bottom:12px;"><?php esc_html_e( 'Control which crawler types can access each post type.', 'arvo-geo' ); ?></p>
				<table class="widefat" style="max-width:500px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Post Type', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Access', 'arvo-geo' ); ?></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $post_types as $pt ) :
						if ( 'attachment' === $pt->name ) { continue; }
						$current_mode = $pt_block_modes[ $pt->name ] ?? 'allow';
					?>
						<tr>
							<td><strong><?php echo esc_html( $pt->label ); ?></strong></td>
							<td>
								<select name="pt_block_mode[<?php echo esc_attr( $pt->name ); ?>]">
									<option value="allow" <?php selected( $current_mode, 'allow' ); ?>><?php esc_html_e( 'Allow All', 'arvo-geo' ); ?></option>
									<option value="block_training" <?php selected( $current_mode, 'block_training' ); ?>><?php esc_html_e( 'Block Training Only', 'arvo-geo' ); ?></option>
									<option value="block_search" <?php selected( $current_mode, 'block_search' ); ?>><?php esc_html_e( 'Block Search Only', 'arvo-geo' ); ?></option>
									<option value="block" <?php selected( $current_mode, 'block' ); ?>><?php esc_html_e( 'Block All', 'arvo-geo' ); ?></option>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'URL Pattern Rules', 'arvo-geo' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Use * as wildcard. Example: /internal/*, /pricing/*', 'arvo-geo' ); ?></p>
				<table id="wpgeo-url-rules" class="widefat" style="max-width:700px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Pattern', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Action', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Scope', 'arvo-geo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						if ( empty( $rules ) ) {
							$rules = array( array( 'pattern' => '', 'action' => 'block', 'crawler_scope' => 'all' ) );
						}
						foreach ( $rules as $i => $rule ) :
						?>
						<tr>
							<td><input type="text" name="rule_pattern[]" value="<?php echo esc_attr( $rule['pattern'] ); ?>" class="regular-text" placeholder="/example/*"></td>
							<td>
								<select name="rule_action[]">
									<option value="block" <?php selected( $rule['action'], 'block' ); ?>><?php esc_html_e( 'Block', 'arvo-geo' ); ?></option>
									<option value="allow" <?php selected( $rule['action'], 'allow' ); ?>><?php esc_html_e( 'Allow', 'arvo-geo' ); ?></option>
								</select>
							</td>
							<td>
								<select name="rule_scope[]">
									<option value="all" <?php selected( $rule['crawler_scope'], 'all' ); ?>><?php esc_html_e( 'All crawlers', 'arvo-geo' ); ?></option>
									<option value="training" <?php selected( $rule['crawler_scope'], 'training' ); ?>><?php esc_html_e( 'Training only', 'arvo-geo' ); ?></option>
									<option value="search" <?php selected( $rule['crawler_scope'], 'search' ); ?>><?php esc_html_e( 'Search only', 'arvo-geo' ); ?></option>
									<option value="user" <?php selected( $rule['crawler_scope'], 'user' ); ?>><?php esc_html_e( 'User only', 'arvo-geo' ); ?></option>
								</select>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="button" id="wpgeo-add-rule" class="button button-secondary"><?php esc_html_e( '+ Add Rule', 'arvo-geo' ); ?></button></p>

				<?php submit_button( __( 'Save Access Control', 'arvo-geo' ) ); ?>
			</form>
		</div>
		<?php
	}
}

new WPGEO_Access_Control();
