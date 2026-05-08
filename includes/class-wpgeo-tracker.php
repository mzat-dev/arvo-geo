<?php
/**
 * AI Crawler Tracker class.
 *
 * Core data engine: detects AI crawlers, logs visits with dedup,
 * tracks compliance, and batches DB writes on shutdown.
 * Also handles AI referral traffic detection and daily maintenance cron.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Tracker {

	/**
	 * In-memory buffer for batch insert on shutdown.
	 * Public so access control can update block status on buffered hits.
	 *
	 * @var array
	 */
	public static $hit_buffer = array();

	/**
	 * Known AI crawler lookup table.
	 * UA substring => array( company, type ).
	 *
	 * @var array
	 */
	private static $crawler_map = array(
		'GPTBot'             => array( 'OpenAI',       'training' ),
		'OAI-SearchBot'      => array( 'OpenAI',       'search' ),
		'ChatGPT-User'       => array( 'OpenAI',       'user' ),
		'ClaudeBot'          => array( 'Anthropic',    'training' ),
		'Claude-SearchBot'   => array( 'Anthropic',    'search' ),
		'Claude-User'        => array( 'Anthropic',    'user' ),
		'PerplexityBot'      => array( 'Perplexity',   'search' ),
		'Perplexity-User'    => array( 'Perplexity',   'user' ),
		'Google-Extended'    => array( 'Google',       'training' ),
		'Applebot-Extended'  => array( 'Apple',        'training' ),
		'Amazonbot'          => array( 'Amazon',       'search' ),
		'Meta-ExternalAgent' => array( 'Meta',         'training' ),
		'CCBot'              => array( 'Common Crawl', 'training' ),
		'Bytespider'         => array( 'ByteDance',    'training' ),
		'cohere-ai'          => array( 'Cohere',       'training' ),
		'DeepSeekBot'        => array( 'DeepSeek',     'training' ),
	);

	/**
	 * Non-AI bots to exclude from unknown bot detection.
	 *
	 * @var array
	 */
	private static $exclude_bots = array(
		'Googlebot', 'Bingbot', 'Slurp', 'DuckDuckBot', 'Baiduspider',
		'YandexBot', 'Sogou', 'facebookexternalhit', 'Twitterbot',
		'LinkedInBot', 'WhatsApp', 'Discordbot', 'TelegramBot',
		'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot',
		'PetalBot', 'UptimeRobot', 'Pingdom', 'StatusCake',
		'SpiderLing', 'Screaming Frog', 'Moz', 'Majestic',
		'archive.org_bot', 'ia_archiver', 'Applebot', 'CriteoBot',
		'DataForSeoBot', 'Bytespider', 'ZoominfoBot', 'Grapeshot',
		'HeadlessChrome', 'Lighthouse', 'GTmetrix', 'PageSpeed',
		'SiteAuditBot', 'BLEXBot', 'Seekport', 'Hatena',
	);

	/**
	 * AI search referral domains.
	 *
	 * @var array
	 */
	private static $ai_referral_domains = array(
		'chat.openai.com'        => 'chatgpt',
		'chatgpt.com'            => 'chatgpt',
		'perplexity.ai'          => 'perplexity',
		'gemini.google.com'      => 'gemini',
		'claude.ai'              => 'claude',
		'copilot.microsoft.com'  => 'copilot',
		'you.com'                => 'you',
		'phind.com'              => 'phind',
		'kagi.com'               => 'kagi',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		$settings = WPGEO_Settings::get_settings();
		if ( ! $settings['enable_tracker'] ) {
			return;
		}

		add_action( 'init', array( $this, 'detect_crawler' ), 1 );
		add_action( 'template_redirect', array( $this, 'detect_referral' ), 5 );
		add_action( 'shutdown', array( $this, 'flush_buffer' ) );
		add_action( 'wpgeo_daily_maintenance', array( $this, 'daily_maintenance' ) );
	}

	/**
	 * Detect AI crawler on every request (init priority 1).
	 */
	public function detect_crawler() {
		if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return;
		}

		$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

		// Quick negative check for fast exit (99%+ of requests).
		$quick_keywords = array( 'bot', 'Bot', 'crawl', 'Crawl', 'spider', 'Spider', 'AI', 'ai', 'GPT', 'Claude', 'Perplexity', 'Extended', 'cohere', 'DeepSeek' );
		$found_keyword  = false;
		foreach ( $quick_keywords as $kw ) {
			if ( false !== strpos( $ua, $kw ) ) {
				$found_keyword = true;
				break;
			}
		}
		if ( ! $found_keyword ) {
			return;
		}

		$start_time   = microtime( true );
		$crawler_name = '';
		$company      = '';
		$type         = '';
		$is_new_bot   = 0;

		// Exact substring match against known crawlers (hardcoded + remote).
		$effective_map = self::get_effective_crawler_map();
		foreach ( $effective_map as $name => $info ) {
			if ( false !== strpos( $ua, $name ) ) {
				$crawler_name = $name;
				$company      = $info[0];
				$type         = $info[1];
				break;
			}
		}

		// Unknown bot detection.
		if ( empty( $crawler_name ) ) {
			// Exclude known non-AI bots.
			foreach ( self::$exclude_bots as $exclude ) {
				if ( false !== strpos( $ua, $exclude ) ) {
					return;
				}
			}

			// Exclude normal browsers (Chrome, Firefox, Safari, Edge) — not AI bots.
			if ( preg_match( '/Mozilla\/5\.0.*(?:Chrome|Firefox|Safari|Edg|Opera|Vivaldi|Brave)\/[\d.]+/', $ua ) ) {
				return;
			}

			// Flag as unknown AI bot.
			$crawler_name = 'unknown_' . substr( md5( $ua ), 0, 8 );
			$company      = 'Unknown';
			$type         = 'unknown';
			$is_new_bot   = 1;
		}

		// Rate limiting: dedup key = md5(crawler_name + url_path + hour).
		$url_path  = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$hour_key  = gmdate( 'YmdH' );
		$dedup_key = md5( $crawler_name . $url_path . $hour_key );
		$transient = 'wpgeo_dedup_' . $dedup_key;

		if ( get_transient( $transient ) ) {
			return;
		}
		set_transient( $transient, 1, HOUR_IN_SECONDS );

		// IP hashing.
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$salt    = get_option( 'wpgeo_tracker_salt', '' );
		$ip_hash = hash( 'sha256', $ip . $salt );

		// Resolve post ID.
		$post_id      = 0;
		$post_type    = '';
		$content_type = '';
		$queried      = get_queried_object();
		if ( $queried instanceof WP_Post ) {
			$post_id      = $queried->ID;
			$post_type    = $queried->post_type;
			$meta_type    = new WPGEO_Meta_Tags();
			$content_type = $meta_type->detect_content_type( $queried );
		}

		// Robots.txt compliance check.
		$settings           = WPGEO_Settings::get_settings();
		$robots_txt_status  = 'allow';
		$is_violation       = 0;

		if ( in_array( $crawler_name, $settings['ai_crawlers_block'], true ) ) {
			$robots_txt_status = 'disallow';
			// Bot is here despite being blocked — violation.
			$is_violation = 1;
		}

		$elapsed = (int) ( ( microtime( true ) - $start_time ) * 1000 );

		// Buffer the hit for batch insert on shutdown.
		self::$hit_buffer[] = array(
			'crawler_name'      => $crawler_name,
			'crawler_company'   => $company,
			'crawler_type'      => $type,
			'url_path'          => mb_substr( $url_path, 0, 2048 ),
			'post_id'           => $post_id,
			'post_type'         => $post_type,
			'content_type'      => $content_type,
			'user_agent'        => mb_substr( $ua, 0, 500 ),
			'ip_hash'           => $ip_hash,
			'timestamp'         => current_time( 'mysql', true ),
			'http_status'       => http_response_code() ?: 200,
			'response_size'     => 0,
			'is_new_bot'        => $is_new_bot,
			'was_blocked'       => 0,
			'block_rule'        => '',
			'robots_txt_status' => $robots_txt_status,
			'is_violation'      => $is_violation,
			'response_time_ms'  => $elapsed,
		);
	}

	/**
	 * Detect AI search engine referral traffic.
	 */
	public function detect_referral() {
		if ( is_admin() || ! isset( $_SERVER['HTTP_REFERER'] ) ) {
			return;
		}

		$referer = sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		$host    = wp_parse_url( $referer, PHP_URL_HOST );
		if ( ! $host ) {
			return;
		}

		$source = '';
		foreach ( self::$ai_referral_domains as $domain => $name ) {
			if ( $host === $domain || false !== strpos( $host, '.' . $domain ) ) {
				$source = $name;
				break;
			}
		}

		if ( empty( $source ) ) {
			return;
		}

		// Rate limiting: dedup referral inserts (1 per source per URL per 10 min).
		$url_path     = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$ref_dedup    = 'wpgeo_ref_' . md5( $source . $url_path );
		if ( get_transient( $ref_dedup ) ) {
			return;
		}
		set_transient( $ref_dedup, 1, 10 * MINUTE_IN_SECONDS );

		global $wpdb;
		$post_id      = 0;
		$content_type = '';
		$geo_score    = 0;

		$queried = get_queried_object();
		if ( $queried instanceof WP_Post ) {
			$post_id      = $queried->ID;
			$content_type = get_post_meta( $post_id, '_wpgeo_content_type', true );
			$geo_score    = (int) get_post_meta( $post_id, '_wpgeo_geo_score', true );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'wpgeo_ai_referrals',
			array(
				'source'       => $source,
				'landing_path' => mb_substr( $url_path, 0, 2048 ),
				'post_id'      => $post_id,
				'content_type' => $content_type,
				'geo_score'    => $geo_score,
				'timestamp'    => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%d', '%s', '%d', '%s' )
		);

		// Increment post meta atomically.
		if ( $post_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare(
				'INSERT INTO %i (post_id, meta_key, meta_value) VALUES (%d, %s, 1)
				ON DUPLICATE KEY UPDATE meta_value = meta_value + 1',
				$wpdb->postmeta,
				$post_id,
				'_wpgeo_ai_referral_total'
			) );

			$source_key = '_wpgeo_ai_referral_' . sanitize_key( $source );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare(
				'INSERT INTO %i (post_id, meta_key, meta_value) VALUES (%d, %s, 1)
				ON DUPLICATE KEY UPDATE meta_value = meta_value + 1',
				$wpdb->postmeta,
				$post_id,
				$source_key
			) );
		}
	}

	/**
	 * Flush hit buffer to database on shutdown.
	 */
	public function flush_buffer() {
		if ( empty( self::$hit_buffer ) ) {
			return;
		}

		global $wpdb;

		foreach ( self::$hit_buffer as $hit ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert( $wpdb->prefix . 'wpgeo_crawler_log', $hit, array(
				'%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s',
				'%s', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d',
			) );

			// Increment post meta counters atomically via SQL to avoid race conditions.
			if ( $hit['post_id'] > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( $wpdb->prepare(
					'INSERT INTO %i (post_id, meta_key, meta_value) VALUES (%d, %s, 1)
					ON DUPLICATE KEY UPDATE meta_value = meta_value + 1',
					$wpdb->postmeta,
					$hit['post_id'],
					'_wpgeo_crawl_total'
				) );

				$crawler_key = '_wpgeo_crawl_' . sanitize_key( $hit['crawler_name'] );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( $wpdb->prepare(
					'INSERT INTO %i (post_id, meta_key, meta_value) VALUES (%d, %s, 1)
					ON DUPLICATE KEY UPDATE meta_value = meta_value + 1',
					$wpdb->postmeta,
					$hit['post_id'],
					$crawler_key
				) );
			}
		}

		self::$hit_buffer = array();

		// Layer 3: Bot-triggered aggregation if overdue.
		$this->maybe_lightweight_aggregation();
	}

	/**
	 * Daily maintenance cron job.
	 *
	 * Aggregates daily stats and cleans old data.
	 */
	public function daily_maintenance() {
		global $wpdb;
		$settings = WPGEO_Settings::get_settings();

		$yesterday = gmdate( 'Y-m-d', strtotime( '-1 day' ) );

		// 1. Aggregate yesterday's data into daily table.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT crawler_name, crawler_company, crawler_type,
				COUNT(*) as hit_count,
				COUNT(DISTINCT url_path) as unique_pages,
				COUNT(DISTINCT CASE WHEN post_id > 0 THEN post_id END) as unique_posts
			FROM %i
			WHERE DATE(timestamp) = %s
			GROUP BY crawler_name, crawler_company, crawler_type',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$yesterday
		) );

		foreach ( $rows as $row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare(
				'INSERT INTO %i (date, crawler_name, crawler_company, crawler_type, hit_count, unique_pages, unique_posts)
				VALUES (%s, %s, %s, %s, %d, %d, %d)
				ON DUPLICATE KEY UPDATE
					hit_count = VALUES(hit_count),
					unique_pages = VALUES(unique_pages),
					unique_posts = VALUES(unique_posts)',
				$wpdb->prefix . 'wpgeo_crawler_daily',
				$yesterday,
				$row->crawler_name,
				$row->crawler_company,
				$row->crawler_type,
				$row->hit_count,
				$row->unique_pages,
				$row->unique_posts
			) );
		}

		// 2. Purge old raw log entries.
		$retention = (int) $settings['tracker_retention_days'];
		$cutoff    = gmdate( 'Y-m-d H:i:s', strtotime( "-{$retention} days" ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare(
			'DELETE FROM %i WHERE timestamp < %s',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$cutoff
		) );

		// 3. Purge old daily aggregates (>365 days).
		$agg_retention = (int) $settings['tracker_aggregate_retention_days'];
		$agg_cutoff    = gmdate( 'Y-m-d', strtotime( "-{$agg_retention} days" ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare(
			'DELETE FROM %i WHERE date < %s',
			$wpdb->prefix . 'wpgeo_crawler_daily',
			$agg_cutoff
		) );

		// 4. Auto-retention: if raw log > 500k rows, reduce to 30 days.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $wpdb->prefix . 'wpgeo_crawler_log' ) );
		if ( $count > 500000 ) {
			$emergency_cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-30 days' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( $wpdb->prepare(
				'DELETE FROM %i WHERE timestamp < %s',
				$wpdb->prefix . 'wpgeo_crawler_log',
				$emergency_cutoff
			) );

			// Set admin notice.
			set_transient( 'wpgeo_auto_retention_notice', 1, DAY_IN_SECONDS );
		}

		// 5. Purge old referral data (>365 days).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare(
			'DELETE FROM %i WHERE timestamp < %s',
			$wpdb->prefix . 'wpgeo_ai_referrals',
			$cutoff
		) );

		// Mark last run.
		set_transient( 'wpgeo_last_daily_maintenance', time(), DAY_IN_SECONDS );
	}

	/**
	 * Layer 2: Admin-load fallback.
	 *
	 * On admin_init, check if maintenance is overdue (>26 hours)
	 * and schedule it to run on shutdown (non-blocking).
	 */
	public static function check_overdue_maintenance() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$last = get_transient( 'wpgeo_last_daily_maintenance' );
		if ( ! $last || ( time() - $last ) > 93600 ) { // 26 hours.
			add_action( 'shutdown', array( __CLASS__, 'run_deferred_maintenance' ) );
		}
	}

	/**
	 * Run deferred maintenance (Layer 2 shutdown callback).
	 */
	public static function run_deferred_maintenance() {
		$tracker = new self();
		$tracker->daily_maintenance();
	}

	/**
	 * Layer 3: Bot-triggered lightweight aggregation.
	 *
	 * Called after batch insert on shutdown — if maintenance
	 * is overdue, run a lightweight aggregation.
	 */
	private function maybe_lightweight_aggregation() {
		$last = get_transient( 'wpgeo_last_daily_maintenance' );
		if ( $last && ( time() - $last ) < 93600 ) {
			return; // Not overdue.
		}

		// Lock to prevent concurrent maintenance runs.
		$lock_key = 'wpgeo_maintenance_lock';
		if ( get_transient( $lock_key ) ) {
			return;
		}
		set_transient( $lock_key, 1, 300 ); // 5 min lock.

		$this->daily_maintenance();

		delete_transient( $lock_key );
	}

	/**
	 * Get the hardcoded crawler map.
	 *
	 * @return array
	 */
	public static function get_crawler_map() {
		return self::$crawler_map;
	}

	/**
	 * Get effective crawler map (same as hardcoded map + custom crawlers).
	 *
	 * @return array Map of UA pattern => array( company, type ).
	 */
	public static function get_effective_crawler_map() {
		$map = self::$crawler_map;

		// Merge user-defined custom crawlers.
		$custom = get_option( 'wpgeo_custom_crawlers', array() );
		if ( ! empty( $custom ) && is_array( $custom ) ) {
			foreach ( $custom as $crawler ) {
				$pattern = isset( $crawler['user_agent_pattern'] ) ? sanitize_text_field( $crawler['user_agent_pattern'] ) : '';
				$company = isset( $crawler['company'] ) ? sanitize_text_field( $crawler['company'] ) : '';
				$type    = isset( $crawler['type'] ) ? sanitize_text_field( $crawler['type'] ) : 'training';

				if ( strlen( $pattern ) < 3 || empty( $company ) ) {
					continue;
				}
				$map[ $pattern ] = array( $company, $type );
			}
		}

		return $map;
	}

	/**
	 * Show admin notice for new crawlers pending review.
	 */
	public static function new_crawler_admin_notice() {
		$pending = get_option( 'wpgeo_new_crawlers_pending', array() );
		if ( empty( $pending ) ) {
			return;
		}

		$count = count( $pending );
		$names = implode( ', ', array_slice( $pending, 0, 3 ) );
		if ( $count > 3 ) {
			$names .= sprintf( ' (+%d more)', $count - 3 );
		}

		$url = admin_url( 'admin.php?page=wpgeo-access-control' );
		?>
		<div class="notice notice-info is-dismissible wpgeo-new-crawler-notice">
			<p>
				<strong>Arvo GEO:</strong>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: 1: count, 2: crawler names, 3: link open, 4: link close */
						_n(
							'%1$d new AI crawler detected (%2$s). %3$sConfigure access%4$s',
							'%1$d new AI crawlers detected (%2$s). %3$sConfigure access%4$s',
							$count,
							'arvo-geo'
						),
						$count,
						esc_html( $names ),
						'<a href="' . esc_url( $url ) . '">',
						' &rarr;</a>'
					),
					array( 'a' => array( 'href' => array() ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Add badge count to Access Control menu item for new crawlers.
	 */
	public static function add_menu_badge() {
		global $submenu;
		$pending = get_option( 'wpgeo_new_crawlers_pending', array() );
		if ( empty( $pending ) || ! isset( $submenu['arvo-geo'] ) ) {
			return;
		}

		$count = count( $pending );
		foreach ( $submenu['arvo-geo'] as &$item ) {
			if ( 'wpgeo-access-control' === $item[2] ) {
				$item[0] .= sprintf(
					' <span class="update-plugins count-%d"><span class="plugin-count">%d</span></span>',
					$count,
					$count
				);
				break;
			}
		}
	}

	/**
	 * Dismiss new crawlers notice via AJAX.
	 */
	public static function ajax_dismiss_new_crawlers() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error();
		}
		delete_option( 'wpgeo_new_crawlers_pending' );
		wp_send_json_success();
	}

	/**
	 * Get AI referral domain map.
	 *
	 * @return array
	 */
	public static function get_referral_domains() {
		return self::$ai_referral_domains;
	}
}

// Layer 2: Check overdue maintenance on admin page loads.
add_action( 'admin_init', array( 'WPGEO_Tracker', 'check_overdue_maintenance' ), 99 );


// Admin notices for new crawlers.
add_action( 'admin_notices', array( 'WPGEO_Tracker', 'new_crawler_admin_notice' ) );
add_action( 'admin_menu', array( 'WPGEO_Tracker', 'add_menu_badge' ), 999 );
add_action( 'wp_ajax_wpgeo_dismiss_new_crawlers', array( 'WPGEO_Tracker', 'ajax_dismiss_new_crawlers' ) );

new WPGEO_Tracker();
