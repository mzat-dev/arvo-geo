<?php
/**
 * Robots.txt Suggestions class.
 *
 * Generates robots.txt rule suggestions for AI crawlers
 * with copy-to-clipboard admin UI.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Robots {

	/**
	 * Known AI crawlers with their details.
	 *
	 * @var array
	 */
	public static $crawlers = array(
		'GPTBot'             => array( 'company' => 'OpenAI',       'type' => 'training' ),
		'OAI-SearchBot'      => array( 'company' => 'OpenAI',       'type' => 'search' ),
		'ChatGPT-User'       => array( 'company' => 'OpenAI',       'type' => 'user' ),
		'ClaudeBot'          => array( 'company' => 'Anthropic',    'type' => 'training' ),
		'Claude-SearchBot'   => array( 'company' => 'Anthropic',    'type' => 'search' ),
		'Claude-User'        => array( 'company' => 'Anthropic',    'type' => 'user' ),
		'PerplexityBot'      => array( 'company' => 'Perplexity',   'type' => 'search' ),
		'Perplexity-User'    => array( 'company' => 'Perplexity',   'type' => 'user' ),
		'Google-Extended'    => array( 'company' => 'Google',       'type' => 'training' ),
		'Applebot-Extended'  => array( 'company' => 'Apple',        'type' => 'training' ),
		'Amazonbot'          => array( 'company' => 'Amazon',       'type' => 'search' ),
		'Meta-ExternalAgent' => array( 'company' => 'Meta',         'type' => 'training' ),
		'CCBot'              => array( 'company' => 'Common Crawl', 'type' => 'training' ),
		'Bytespider'         => array( 'company' => 'ByteDance',    'type' => 'training' ),
		'cohere-ai'          => array( 'company' => 'Cohere',       'type' => 'training' ),
		'DeepSeekBot'        => array( 'company' => 'DeepSeek',     'type' => 'training' ),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'handle_save' ) );

		// Auto-modify robots.txt via WordPress filter.
		$settings = WPGEO_Settings::get_settings();
		if ( ! empty( $settings['auto_modify_robots'] ) ) {
			add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 99, 2 );
		}

		// Admin notice if physical robots.txt exists.
		if ( is_admin() && file_exists( ABSPATH . 'robots.txt' ) ) {
			add_action( 'admin_notices', array( $this, 'physical_robots_notice' ) );
		}
	}

	/**
	 * Filter WordPress dynamic robots.txt output.
	 *
	 * @param string $output The robots.txt content.
	 * @param int    $public Whether the site is public.
	 * @return string Modified robots.txt.
	 */
	public function filter_robots_txt( $output, $public ) {
		$settings = WPGEO_Settings::get_settings();
		$rules    = "\n# === Arvo GEO — AI Crawler Rules ===\n";

		// Blocked crawlers.
		foreach ( $settings['ai_crawlers_block'] as $crawler ) {
			$rules .= "User-agent: {$crawler}\nDisallow: /\n\n";
		}

		// Allowed crawlers.
		foreach ( $settings['ai_crawlers_allow'] as $crawler ) {
			$rules .= "User-agent: {$crawler}\nAllow: /\n\n";
		}

		// llms.txt reference.
		if ( ! empty( $settings['enable_llms_txt'] ) ) {
			$rules .= "# AI Crawler Guidance: " . home_url( '/llms.txt' ) . "\n";
		}

		return $output . $rules;
	}

	/**
	 * Show admin notice when a physical robots.txt file exists.
	 */
	public function physical_robots_notice() {
		$screen = get_current_screen();
		if ( ! $screen || false === strpos( $screen->id, 'wpgeo' ) ) {
			return;
		}
		?>
		<div class="notice notice-warning">
			<p><strong>Arvo GEO:</strong> <?php esc_html_e( 'A physical robots.txt file exists in your site root. WordPress cannot dynamically modify it. To enable automatic AI crawler rules, delete the physical file and let WordPress manage robots.txt.', 'arvo-geo' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Handle save of crawler allow/block settings.
	 */
	public function handle_save() {
		if ( ! isset( $_POST['wpgeo_robots_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wpgeo_robots_nonce'] ) ), 'wpgeo_save_robots' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();

		$allow = array();
		$block = array();

		foreach ( array_keys( self::$crawlers ) as $crawler ) {
			$field = 'crawler_' . sanitize_key( $crawler );
			if ( isset( $_POST[ $field ] ) && 'block' === sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) ) {
				$block[] = $crawler;
			} else {
				$allow[] = $crawler;
			}
		}

		$settings['ai_crawlers_allow'] = $allow;
		$settings['ai_crawlers_block'] = $block;
		$settings['auto_modify_robots'] = isset( $_POST['auto_modify_robots'] ) ? 1 : 0;
		update_option( WPGEO_Settings::OPTION_NAME, $settings );

		add_settings_error( 'wpgeo_robots', 'robots_updated', __( 'AI Crawler settings saved.', 'arvo-geo' ), 'updated' );
	}

	/**
	 * Generate robots.txt text block based on current settings.
	 *
	 * @return string
	 */
	public static function generate_robots_text() {
		$settings = WPGEO_Settings::get_settings();
		$lines    = array();
		$lines[]  = '# Arvo GEO - AI Crawler Rules';
		$lines[]  = '# Generated: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC';
		$lines[]  = '';

		foreach ( self::$crawlers as $name => $info ) {
			$is_blocked = in_array( $name, $settings['ai_crawlers_block'], true );
			$lines[]    = 'User-agent: ' . $name;
			if ( $is_blocked ) {
				$lines[] = 'Disallow: /';
			} else {
				$lines[] = 'Allow: /';
			}
			$lines[] = '';
		}

		return implode( "\n", $lines );
	}

	/**
	 * Render the AI Crawlers admin page.
	 * Called by WPGEO_Settings via the menu callback.
	 */
	public static function render_page() {
		$settings = WPGEO_Settings::get_settings();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arvo GEO — Robots.txt', 'arvo-geo' ); ?></h1>
			<?php settings_errors( 'wpgeo_robots' ); ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'wpgeo_save_robots', 'wpgeo_robots_nonce' ); ?>

				<h2><?php esc_html_e( 'Auto-Apply to Robots.txt', 'arvo-geo' ); ?></h2>
				<label style="display:flex;align-items:center;gap:8px;margin-bottom:16px;">
					<input type="checkbox" name="auto_modify_robots" value="1" <?php checked( $settings['auto_modify_robots'], 1 ); ?>>
					<span><?php esc_html_e( 'Automatically inject AI crawler rules into your WordPress robots.txt', 'arvo-geo' ); ?></span>
				</label>
				<?php if ( file_exists( ABSPATH . 'robots.txt' ) ) : ?>
					<div class="wpgeo-info-box wpgeo-info-box--yellow">
						<div class="wpgeo-info-box__icon">&#9888;</div>
						<div><?php esc_html_e( 'A physical robots.txt file exists in your site root. WordPress cannot filter it — auto-apply only works with the virtual robots.txt. Delete or rename the physical file to use auto-apply.', 'arvo-geo' ); ?></div>
					</div>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Crawler Allow/Block Settings', 'arvo-geo' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Choose which AI crawlers to allow or block.', 'arvo-geo' ); ?></p>

				<table class="widefat striped" style="max-width:700px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Crawler', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Company', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Type', 'arvo-geo' ); ?></th>
							<th><?php esc_html_e( 'Status', 'arvo-geo' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( self::$crawlers as $name => $info ) :
							$field     = 'crawler_' . sanitize_key( $name );
							$blocked   = in_array( $name, $settings['ai_crawlers_block'], true );
						?>
						<tr>
							<td><code><?php echo esc_html( $name ); ?></code></td>
							<td><?php echo esc_html( $info['company'] ); ?></td>
							<td><?php echo esc_html( ucfirst( $info['type'] ) ); ?></td>
							<td>
								<select name="<?php echo esc_attr( $field ); ?>">
									<option value="allow" <?php selected( $blocked, false ); ?>><?php esc_html_e( 'Allow', 'arvo-geo' ); ?></option>
									<option value="block" <?php selected( $blocked, true ); ?>><?php esc_html_e( 'Block', 'arvo-geo' ); ?></option>
								</select>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php submit_button( __( 'Save Crawler Settings', 'arvo-geo' ) ); ?>
			</form>

			<hr>

			<h2><?php esc_html_e( 'Robots.txt Preview', 'arvo-geo' ); ?></h2>
			<?php if ( ! empty( $settings['auto_modify_robots'] ) ) : ?>
				<p class="description" style="color:var(--wpgeo-score-good);">&#10004; <?php esc_html_e( 'These rules are automatically applied to your robots.txt.', 'arvo-geo' ); ?></p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Enable "Auto-Apply" above to inject these rules automatically, or copy them manually.', 'arvo-geo' ); ?></p>
			<?php endif; ?>

			<textarea id="wpgeo-robots-text" readonly rows="20" class="large-text code"><?php echo esc_textarea( self::generate_robots_text() ); ?></textarea>

			<p>
				<button type="button" id="wpgeo-copy-robots" class="button button-secondary">
					<?php esc_html_e( 'Copy to Clipboard', 'arvo-geo' ); ?>
				</button>
				<span id="wpgeo-copy-feedback" style="display:none;color:var(--wpgeo-score-good);margin-left:10px;font-weight:600;">
					<?php esc_html_e( 'Copied!', 'arvo-geo' ); ?>
				</span>
			</p>
		</div>
		<?php
	}
}

new WPGEO_Robots();
