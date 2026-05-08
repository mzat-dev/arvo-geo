<?php
/**
 * llms.txt Generator class.
 *
 * Auto-generates and serves the /llms.txt file that helps AI crawlers
 * understand the site structure and content.
 * Generated in the site's language (via text domain) with English fallback.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Llms_Txt {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wpgeo_llms_txt_regen', array( __CLASS__, 'write_file' ) );
		add_action( 'save_post', array( $this, 'maybe_regenerate' ), 20 );
		add_action( 'init', array( $this, 'register_rewrite' ) );
		add_action( 'template_redirect', array( $this, 'serve_dynamic' ) );
		add_filter( 'query_vars', array( $this, 'add_query_var' ) );
		add_action( 'wp_ajax_wpgeo_regenerate_llms', array( $this, 'ajax_regenerate' ) );
	}

	/**
	 * Generate the llms.txt content as a Markdown string.
	 *
	 * @return string
	 */
	public static function generate_content() {
		$settings   = WPGEO_Settings::get_settings();
		$site_name  = get_bloginfo( 'name' );
		$site_desc  = ! empty( $settings['site_description'] )
			? $settings['site_description']
			: get_bloginfo( 'description' );
		$max_urls   = (int) $settings['llms_txt_max_posts'];
		$post_types = $settings['llms_txt_post_types'];

		$lines = array();

		// Header.
		$lines[] = '# ' . $site_name;
		$lines[] = '';
		if ( $site_desc ) {
			$lines[] = '> ' . $site_desc;
			$lines[] = '';
		}
		$lines[] = sprintf(
			/* translators: %s: generation date */
			__( 'Last generated: %s', 'arvo-geo' ),
			gmdate( 'Y-m-d H:i:s' ) . ' UTC'
		);
		$lines[] = '';

		// Main pages (static pages).
		$front_page_id = (int) get_option( 'page_on_front' );
		$blog_page_id  = (int) get_option( 'page_for_posts' );

		$main_pages = get_pages( array(
			'sort_column' => 'menu_order',
			'number'      => 10,
			'parent'      => 0,
		) );

		if ( $main_pages ) {
			$lines[] = '## ' . __( 'Main Pages', 'arvo-geo' );
			$lines[] = '';
			foreach ( $main_pages as $page ) {
				if ( '1' === get_post_meta( $page->ID, '_wpgeo_exclude_llms', true ) ) {
					continue;
				}
				$desc = WPGEO_Settings::get_meta_description( $page->ID );
				$desc = $desc ? ': ' . wp_trim_words( $desc, 15, '...' ) : '';
				$lines[] = '- [' . get_the_title( $page ) . '](' . get_permalink( $page ) . ')' . $desc;
			}
			$lines[] = '';
		}

		// Content categories.
		$categories = get_categories( array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
			'number'     => 20,
		) );

		if ( $categories ) {
			$lines[] = '## ' . __( 'Content Categories', 'arvo-geo' );
			$lines[] = '';
			foreach ( $categories as $cat ) {
				$desc = ! empty( $cat->description )
					? ': ' . wp_trim_words( $cat->description, 15, '...' )
					: sprintf(
						/* translators: %d: number of articles */
						': ' . __( '%d articles', 'arvo-geo' ),
						$cat->count
					);
				$lines[] = '- [' . $cat->name . '](' . get_category_link( $cat ) . ')' . $desc;
			}
			$lines[] = '';
		}

		// Recent content.
		if ( ! empty( $post_types ) ) {
			$recent = get_posts( array(
				'post_type'      => $post_types,
				'post_status'    => 'publish',
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'posts_per_page' => $max_urls,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- required for filtering excluded posts.
					'relation' => 'OR',
					array(
						'key'     => '_wpgeo_exclude_llms',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_wpgeo_exclude_llms',
						'value'   => '1',
						'compare' => '!=',
					),
				),
			) );

			if ( $recent ) {
				$lines[] = '## ' . __( 'Recent Content', 'arvo-geo' );
				$lines[] = '';
				foreach ( $recent as $p ) {
					$desc    = WPGEO_Settings::get_meta_description( $p->ID );
					$excerpt = $desc ? wp_trim_words( $desc, 15, '...' ) : '';
					$date    = get_the_modified_date( 'Y-m-d', $p );
					$entry   = '- [' . get_the_title( $p ) . '](' . get_permalink( $p ) . ')';
					if ( $excerpt ) {
						$entry .= ': ' . $excerpt;
					}
					$entry .= sprintf(
						/* translators: %s: update date */
						' (' . __( 'updated: %s', 'arvo-geo' ) . ')',
						$date
					);
					$lines[] = $entry;
				}
				$lines[] = '';
			}
		}

		// Optional resources.
		$lines[] = '## ' . __( 'Optional', 'arvo-geo' );
		$lines[] = '';

		$feed_url = get_bloginfo( 'rss2_url' );
		if ( $feed_url ) {
			$lines[] = '- [' . __( 'RSS Feed', 'arvo-geo' ) . '](' . $feed_url . ')';
		}

		$sitemap_url = home_url( '/wp-sitemap.xml' );
		$lines[]     = '- [' . __( 'XML Sitemap', 'arvo-geo' ) . '](' . $sitemap_url . ')';

		$robots_url = home_url( '/robots.txt' );
		$lines[]    = '- [' . __( 'Robots.txt', 'arvo-geo' ) . '](' . $robots_url . ')';

		$lines[] = '';

		return implode( "\n", $lines );
	}

	/**
	 * Write llms.txt to the site root.
	 *
	 * @return bool True on success, false on failure.
	 */
	public static function write_file() {
		$content = self::generate_content();
		$path    = ABSPATH . 'llms.txt';

		$result = @file_put_contents( $path, $content );

		if ( false === $result ) {
			update_option( 'wpgeo_llms_txt_dynamic', 1 );
			return false;
		}

		delete_option( 'wpgeo_llms_txt_dynamic' );
		return true;
	}

	/**
	 * Maybe regenerate on post save (throttled to 5 min).
	 *
	 * @param int $post_id Post ID.
	 */
	public function maybe_regenerate( $post_id ) {
		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_llms_txt'] || ! $settings['llms_txt_auto'] ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( 'publish' !== get_post_status( $post_id ) ) {
			return;
		}

		// Throttle: max once per 5 minutes.
		$last = get_transient( 'wpgeo_last_llms_regen' );
		if ( $last ) {
			return;
		}

		set_transient( 'wpgeo_last_llms_regen', time(), 5 * MINUTE_IN_SECONDS );
		self::write_file();
	}

	/**
	 * Register rewrite rule for dynamic fallback.
	 */
	public function register_rewrite() {
		add_rewrite_rule( '^llms\.txt$', 'index.php?wpgeo_llms_txt=1', 'top' );
	}

	/**
	 * Add query var for dynamic serving.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function add_query_var( $vars ) {
		$vars[] = 'wpgeo_llms_txt';
		return $vars;
	}

	/**
	 * Serve llms.txt dynamically if the static file doesn't exist.
	 */
	public function serve_dynamic() {
		if ( ! get_query_var( 'wpgeo_llms_txt' ) ) {
			return;
		}

		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_llms_txt'] ) {
			status_header( 404 );
			exit;
		}

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text response, not HTML context.
		echo self::generate_content();
		exit;
	}

	/**
	 * AJAX handler for manual regeneration.
	 */
	public function ajax_regenerate() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'arvo-geo' ) );
		}

		$success = self::write_file();
		if ( $success ) {
			wp_send_json_success( array( 'message' => __( 'llms.txt regenerated successfully.', 'arvo-geo' ) ) );
		} else {
			wp_send_json_success( array( 'message' => __( 'llms.txt will be served dynamically (file write failed).', 'arvo-geo' ) ) );
		}
	}

	/**
	 * Render the llms.txt admin page.
	 */
	public static function render_page() {
		$static_exists = file_exists( ABSPATH . 'llms.txt' );
		$is_dynamic    = get_option( 'wpgeo_llms_txt_dynamic', 0 );
		$content       = self::generate_content();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Arvo GEO — llms.txt', 'arvo-geo' ); ?></h1>

			<div style="margin-bottom:20px;">
				<strong><?php esc_html_e( 'Status:', 'arvo-geo' ); ?></strong>
				<?php if ( $static_exists ) : ?>
					<span style="color:var(--wpgeo-score-good);">&#10004; <?php esc_html_e( 'Static file active', 'arvo-geo' ); ?></span>
				<?php elseif ( $is_dynamic ) : ?>
					<span style="color:var(--wpgeo-score-ok);">&#9679; <?php esc_html_e( 'Served dynamically (file write permissions issue)', 'arvo-geo' ); ?></span>
				<?php else : ?>
					<span style="color:var(--wpgeo-score-poor);">&#10006; <?php esc_html_e( 'Not generated yet', 'arvo-geo' ); ?></span>
				<?php endif; ?>
				<br>
				<strong><?php esc_html_e( 'URL:', 'arvo-geo' ); ?></strong>
				<a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank"><?php echo esc_html( home_url( '/llms.txt' ) ); ?></a>
			</div>

			<h2><?php esc_html_e( 'Preview', 'arvo-geo' ); ?></h2>
			<textarea readonly rows="25" class="large-text code"><?php echo esc_textarea( $content ); ?></textarea>

			<p>
				<button type="button" id="wpgeo-regen-llms" class="button button-primary">
					<?php esc_html_e( 'Regenerate llms.txt', 'arvo-geo' ); ?>
				</button>
				<span id="wpgeo-regen-feedback" style="display:none;margin-left:10px;font-weight:600;"></span>
			</p>
		</div>
		<?php
	}
}

new WPGEO_Llms_Txt();
