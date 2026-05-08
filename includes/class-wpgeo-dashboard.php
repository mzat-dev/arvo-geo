<?php
/**
 * Dashboard class.
 *
 * Full analytics dashboard with all widgets.
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Dashboard {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_wpgeo_dashboard_widget', array( $this, 'ajax_widget' ) );
	}

	/**
	 * Render the full dashboard page.
	 */
	public static function render_page() {
		$range = 'all';

		$all_widgets = array(
			'GEO' => __( 'GEO Score & Status', 'arvo-geo' ),
			'8A'  => __( 'KPI Summary', 'arvo-geo' ),
			'8B'  => __( 'Crawler Leaderboard', 'arvo-geo' ),
			'8N'  => __( 'Activity Feed', 'arvo-geo' ),
			'OPT' => __( 'Posts Needing Optimization', 'arvo-geo' ),
			'8C'  => __( 'Crawl Volume Timeline', 'arvo-geo' ),
			'8E'  => __( 'Crawler Type Breakdown', 'arvo-geo' ),
			'CNT' => __( 'Content Insights', 'arvo-geo' ),
			'8H'  => __( 'Hourly Activity Heatmap', 'arvo-geo' ),
			'8K'  => __( 'Content Type Popularity', 'arvo-geo' ),
			'8M'  => __( 'Unknown Bot Detection', 'arvo-geo' ),
			'8Q'  => __( 'AI Referral Traffic', 'arvo-geo' ),
			'8R'  => __( 'Access Control Stats', 'arvo-geo' ),
		);
		?>
		<div class="wrap wpgeo-dashboard" data-range="<?php echo esc_attr( $range ); ?>">
			<h1><?php esc_html_e( 'Arvo GEO — Dashboard', 'arvo-geo' ); ?></h1>

			<div class="wpgeo-grid">

				<?php // Section: Overview. ?>
				<div class="wpgeo-section-heading">
					<span class="wpgeo-section-dot" style="background:var(--wpgeo-color-primary);"></span>
					<h2><?php esc_html_e( 'Overview', 'arvo-geo' ); ?></h2>
				</div>
				<div class="wpgeo-section wpgeo-section--overview">
					<?php
					$overview = array(
						'GEO' => array( __( 'GEO Score & Status', 'arvo-geo' ), 4 ),
						'8A'  => array( __( 'KPI Summary', 'arvo-geo' ), 8 ),
						'OPT' => array( __( 'Posts Needing Optimization', 'arvo-geo' ), 6 ),
						'8N'  => array( __( 'Activity Feed', 'arvo-geo' ), 6 ),
					);
					foreach ( $overview as $id => $w ) :
					?>
					<div class="wpgeo-card wpgeo-col-<?php echo esc_attr( $w[1] ); ?> wpgeo-widget-loading" data-widget="<?php echo esc_attr( $id ); ?>">
						<h3><?php echo esc_html( $w[0] ); ?></h3>
						<div class="wpgeo-widget-content"><div class="wpgeo-skeleton" style="height:80px;"></div></div>
					</div>
					<?php endforeach; ?>
				</div>

				<?php // Section: Crawl Activity. ?>
				<div class="wpgeo-section-heading">
					<span class="wpgeo-section-dot" style="background:var(--wpgeo-color-active);"></span>
					<h2><?php esc_html_e( 'Crawl Activity', 'arvo-geo' ); ?></h2>
				</div>
				<div class="wpgeo-section wpgeo-section--activity">
					<?php
					$activity = array(
						'8C' => array( __( 'Crawl Volume Timeline', 'arvo-geo' ), 12 ),
						'8H' => array( __( 'Hourly Activity Heatmap', 'arvo-geo' ), 12 ),
					);
					foreach ( $activity as $id => $w ) :
					?>
					<div class="wpgeo-card wpgeo-col-<?php echo esc_attr( $w[1] ); ?> wpgeo-widget-loading" data-widget="<?php echo esc_attr( $id ); ?>">
						<h3><?php echo esc_html( $w[0] ); ?></h3>
						<div class="wpgeo-widget-content"><div class="wpgeo-skeleton" style="height:80px;"></div></div>
					</div>
					<?php endforeach; ?>
				</div>

				<?php // Section: Traffic & Access. ?>
				<div class="wpgeo-section-heading">
					<span class="wpgeo-section-dot" style="background:var(--wpgeo-color-error);"></span>
					<h2><?php esc_html_e( 'Traffic & Access', 'arvo-geo' ); ?></h2>
				</div>
				<div class="wpgeo-section wpgeo-section--traffic">
					<?php
					$traffic = array(
						'8Q' => array( __( 'AI Referral Traffic', 'arvo-geo' ), 8 ),
						'8R' => array( __( 'Access Control Stats', 'arvo-geo' ), 4 ),
					);
					foreach ( $traffic as $id => $w ) :
					?>
					<div class="wpgeo-card wpgeo-col-<?php echo esc_attr( $w[1] ); ?> wpgeo-widget-loading" data-widget="<?php echo esc_attr( $id ); ?>">
						<h3><?php echo esc_html( $w[0] ); ?></h3>
						<div class="wpgeo-widget-content"><div class="wpgeo-skeleton" style="height:80px;"></div></div>
					</div>
					<?php endforeach; ?>
				</div>

				<?php // Section: Crawler Intelligence. ?>
				<div class="wpgeo-section-heading">
					<span class="wpgeo-section-dot" style="background:var(--wpgeo-color-warning);"></span>
					<h2><?php esc_html_e( 'Crawler Intelligence', 'arvo-geo' ); ?></h2>
				</div>
				<div class="wpgeo-section wpgeo-section--crawlers">
					<?php
					$crawlers = array(
						'8B' => array( __( 'Crawler Leaderboard', 'arvo-geo' ), 6 ),
						'8E' => array( __( 'Crawler Type Breakdown', 'arvo-geo' ), 6 ),
						'8M' => array( __( 'Unknown Bot Detection', 'arvo-geo' ), 12 ),
					);
					foreach ( $crawlers as $id => $w ) :
					?>
					<div class="wpgeo-card wpgeo-col-<?php echo esc_attr( $w[1] ); ?> wpgeo-widget-loading" data-widget="<?php echo esc_attr( $id ); ?>">
						<h3><?php echo esc_html( $w[0] ); ?></h3>
						<div class="wpgeo-widget-content"><div class="wpgeo-skeleton" style="height:80px;"></div></div>
					</div>
					<?php endforeach; ?>
				</div>

				<?php // Section: Content Performance. ?>
				<div class="wpgeo-section-heading">
					<span class="wpgeo-section-dot" style="background:var(--wpgeo-color-section-content);"></span>
					<h2><?php esc_html_e( 'Content Performance', 'arvo-geo' ); ?></h2>
				</div>
				<div class="wpgeo-section wpgeo-section--content">
					<?php
					$content_perf = array(
						'CNT' => array( __( 'Content Insights', 'arvo-geo' ), 8 ),
						'8K'  => array( __( 'Content Type Popularity', 'arvo-geo' ), 4 ),
					);
					foreach ( $content_perf as $id => $w ) :
					?>
					<div class="wpgeo-card wpgeo-col-<?php echo esc_attr( $w[1] ); ?> wpgeo-widget-loading" data-widget="<?php echo esc_attr( $id ); ?>">
						<h3><?php echo esc_html( $w[0] ); ?></h3>
						<div class="wpgeo-widget-content"><div class="wpgeo-skeleton" style="height:80px;"></div></div>
					</div>
					<?php endforeach; ?>
				</div>

			</div>

			<p style="text-align:center;margin-top:24px;font-size:12px;color:#94a3b8;">
				<?php
				printf(
					/* translators: %1$s link open, %2$s link close, %3$s plugin version */
					esc_html__( 'Arvo GEO v%3$s — %1$sContact support%2$s', 'arvo-geo' ),
					'<a href="mailto:hello@arvogeo.com" style="color:#6366f1;">',
					'</a>',
					esc_html( WPGEO_VERSION )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Widget 8A — KPI Summary Cards.
	 *
	 * @param string $range Time range.
	 */
	private static function render_widget_kpi( $range ) {
		global $wpdb;
		$cutoff  = self::range_to_date( $range );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_crawls = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM %i WHERE timestamp >= %s',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$cutoff
		) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$active_crawlers = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT crawler_name) FROM %i WHERE timestamp >= %s',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$cutoff
		) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$pages = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(DISTINCT post_id) FROM %i WHERE timestamp >= %s AND post_id > 0',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$cutoff
		) );

		$days    = max( 1, self::range_to_days( $range ) );
		$avg_day = round( $total_crawls / $days );

		echo '<div class="wpgeo-card wpgeo-kpi-grid">';
		echo '<div class="wpgeo-kpi">';
		echo '<div class="wpgeo-kpi-value">' . esc_html( number_format_i18n( $total_crawls ) ) . '</div>';
		echo '<div class="wpgeo-kpi-label">' . esc_html__( 'Total AI Crawls', 'arvo-geo' ) . '</div>';
		echo '</div>';
		echo '<div class="wpgeo-kpi">';
		echo '<div class="wpgeo-kpi-value">' . esc_html( $active_crawlers ) . '</div>';
		echo '<div class="wpgeo-kpi-label">' . esc_html__( 'Active Crawlers', 'arvo-geo' ) . '</div>';
		echo '</div>';
		echo '<div class="wpgeo-kpi">';
		echo '<div class="wpgeo-kpi-value">' . esc_html( number_format_i18n( $pages ) ) . '</div>';
		echo '<div class="wpgeo-kpi-label">' . esc_html__( 'Pages Discovered', 'arvo-geo' ) . '</div>';
		echo '</div>';
		echo '<div class="wpgeo-kpi">';
		echo '<div class="wpgeo-kpi-value">' . esc_html( number_format_i18n( $avg_day ) ) . '</div>';
		echo '<div class="wpgeo-kpi-label">' . esc_html__( 'Avg/Day', 'arvo-geo' ) . '</div>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Widget 8B — Crawler Leaderboard (Basic: top 5).
	 *
	 * @param string $range Time range.
	 */
	private static function render_widget_leaderboard( $range ) {
		global $wpdb;
		$cutoff = self::range_to_date( $range );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT crawler_name, crawler_company, crawler_type, COUNT(*) as hits
			FROM %i
			WHERE timestamp >= %s
			GROUP BY crawler_name, crawler_company, crawler_type
			ORDER BY hits DESC
			LIMIT 5',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$cutoff
		) );

		echo '<div class="wpgeo-card">';
		echo '<h3>' . esc_html__( 'Crawler Leaderboard', 'arvo-geo' ) . '</h3>';

		if ( $rows ) {
			echo '<table class="widefat striped" style="margin-top:10px;">';
			echo '<thead><tr>';
			echo '<th>' . esc_html__( 'Crawler', 'arvo-geo' ) . '</th>';
			echo '<th>' . esc_html__( 'Company', 'arvo-geo' ) . '</th>';
			echo '<th>' . esc_html__( 'Type', 'arvo-geo' ) . '</th>';
			echo '<th style="text-align:right;">' . esc_html__( 'Hits', 'arvo-geo' ) . '</th>';
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr>';
				echo '<td><code>' . esc_html( $row->crawler_name ) . '</code></td>';
				echo '<td>' . esc_html( $row->crawler_company ) . '</td>';
				echo '<td>' . esc_html( ucfirst( $row->crawler_type ) ) . '</td>';
				echo '<td style="text-align:right;">' . esc_html( number_format_i18n( $row->hits ) ) . '</td>';
				echo '</tr>';
			}
			echo '</tbody></table>';
		} else {
			echo '<p style="color:#999;">' . esc_html__( 'No crawler activity yet. Data appears after AI bots visit your site.', 'arvo-geo' ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Widget 8N — Activity Feed (Basic: last 10).
	 */
	private static function render_widget_feed() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT crawler_name, crawler_company, url_path, timestamp, http_status
			FROM %i
			WHERE timestamp >= %s
			ORDER BY timestamp DESC
			LIMIT 10',
			$wpdb->prefix . 'wpgeo_crawler_log',
			gmdate( 'Y-m-d', strtotime( '-7 days' ) )
		) );

		echo '<div class="wpgeo-card wpgeo-feed">';
		echo '<h3>' . esc_html__( 'Activity Feed', 'arvo-geo' ) . '</h3>';

		if ( $rows ) {
			echo '<div class="wpgeo-feed-list">';
			foreach ( $rows as $row ) {
				$time_ago = human_time_diff( strtotime( $row->timestamp ), time() );
				echo '<div class="wpgeo-feed-item">';
				echo '<span class="wpgeo-feed-crawler">' . esc_html( $row->crawler_name ) . '</span> ';
				echo '<span class="wpgeo-feed-path">' . esc_html( wp_trim_words( $row->url_path, 5, '...' ) ) . '</span>';
				echo '<span class="wpgeo-feed-time">' . esc_html( $time_ago ) . ' ' . esc_html__( 'ago', 'arvo-geo' ) . '</span>';
				echo '</div>';
			}
			echo '</div>';
		} else {
			echo '<p style="color:#999;">' . esc_html__( 'No activity yet.', 'arvo-geo' ) . '</p>';
		}

		echo '</div>';
	}

	/**
	 * Render a Pro widget by ID.
	 *
	 * @param string $id    Widget ID (8C, 8D, etc.).
	 * @param string $title Widget title.
	 * @param string $range Time range.
	 */
	private static function render_pro_widget( $id, $title, $range ) {
		global $wpdb;
		$cutoff = self::range_to_date( $range );

		echo '<div class="wpgeo-card">';
		echo '<h3>' . esc_html( $title ) . '</h3>';

		switch ( $id ) {
			case '8C': // Crawl Volume Timeline — bar chart by company per day.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT DATE(timestamp) AS date, crawler_company, COUNT(*) as hits
					FROM %i WHERE timestamp >= %s
					GROUP BY DATE(timestamp), crawler_company ORDER BY date',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					$dates = array();
					foreach ( $rows as $r ) {
						$dates[ $r->date ][ $r->crawler_company ] = (int) $r->hits;
					}
					$max = 1;
					foreach ( $dates as $d ) { $s = array_sum( $d ); if ( $s > $max ) $max = $s; }
					$w = max( 300, count( $dates ) * 20 );
					echo '<div style="overflow-x:auto;"><svg width="' . absint( $w ) . '" height="150" aria-label="' . esc_attr( $title ) . '">';
					$i = 0;
					$bar_w = max( 4, ( $w / count( $dates ) ) - 2 );
					foreach ( $dates as $d => $companies ) {
						$h = ( array_sum( $companies ) / $max ) * 130;
						$x = $i * ( $bar_w + 2 );
						echo '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( 140 - $h ) . '" width="' . esc_attr( $bar_w ) . '" height="' . esc_attr( $h ) . '" fill="var(--wpgeo-color-primary)" rx="2"><title>' . esc_html( $d . ': ' . array_sum( $companies ) ) . '</title></rect>';
						$i++;
					}
					echo '</svg></div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8D': // Company Market Share — donut.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_company, SUM(hit_count) as hits FROM %i
					WHERE date >= %s GROUP BY crawler_company ORDER BY hits DESC',
					$wpdb->prefix . 'wpgeo_crawler_daily',
					$cutoff
				) );
				if ( $rows ) {
					$total = array_sum( wp_list_pluck( $rows, 'hits' ) );
					$colors = array( '#10a37f', '#d4a574', '#1a73e8', '#ea4335', '#555', '#0866ff', '#ff9900', '#010101', '#666', '#39594d' );
					$angle = 0;
					echo '<div style="display:flex;gap:20px;align-items:center;">';
					echo '<svg width="120" height="120" viewBox="-60 -60 120 120" aria-label="' . esc_attr( $title ) . '">';
					foreach ( $rows as $ci => $row ) {
						$pct   = $row->hits / $total;
						$a1    = $angle;
						$angle += $pct * 360;
						$a2    = $angle;
						$r     = 50;
						$la    = ( $a2 - $a1 > 180 ) ? 1 : 0;
						$x1    = $r * cos( deg2rad( $a1 - 90 ) );
						$y1    = $r * sin( deg2rad( $a1 - 90 ) );
						$x2    = $r * cos( deg2rad( $a2 - 90 ) );
						$y2    = $r * sin( deg2rad( $a2 - 90 ) );
						$c     = isset( $colors[ $ci ] ) ? $colors[ $ci ] : '#999';
						echo '<path d="M0,0 L' . esc_attr( round( $x1, 2 ) ) . ',' . esc_attr( round( $y1, 2 ) ) . ' A' . esc_attr( $r ) . ',' . esc_attr( $r ) . ' 0 ' . esc_attr( $la ) . ',1 ' . esc_attr( round( $x2, 2 ) ) . ',' . esc_attr( round( $y2, 2 ) ) . ' Z" fill="' . esc_attr( $c ) . '"><title>' . esc_html( $row->crawler_company . ': ' . round( $pct * 100 ) . '%' ) . '</title></path>';
					}
					echo '<circle cx="0" cy="0" r="25" fill="white"/>';
					echo '</svg>';
					echo '<div style="font-size:12px;">';
					foreach ( $rows as $ci => $row ) {
						$c = isset( $colors[ $ci ] ) ? $colors[ $ci ] : '#999';
						echo '<div><span style="display:inline-block;width:10px;height:10px;background:' . esc_attr( $c ) . ';border-radius:2px;margin-right:6px;"></span>' . esc_html( $row->crawler_company ) . ' <strong>' . esc_html( round( $row->hits / $total * 100 ) ) . '%</strong></div>';
					}
					echo '</div></div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8E': // Crawler Type Breakdown.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_type, COUNT(*) as hits, COUNT(DISTINCT crawler_name) as crawlers
					FROM %i WHERE timestamp >= %s GROUP BY crawler_type ORDER BY hits DESC',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					echo '<div style="display:flex;gap:15px;">';
					foreach ( $rows as $row ) {
						echo '<div style="flex:1;text-align:center;padding:10px;background:#f9f9f9;border-radius:6px;">';
						echo '<div style="font-size:20px;font-weight:700;">' . esc_html( number_format_i18n( $row->hits ) ) . '</div>';
						echo '<div style="font-size:13px;font-weight:600;text-transform:capitalize;">' . esc_html( $row->crawler_type ) . '</div>';
						echo '<div style="font-size:11px;color:#999;">' . esc_html( $row->crawlers ) . ' ' . esc_html__( 'crawlers', 'arvo-geo' ) . '</div>';
						echo '</div>';
					}
					echo '</div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8F': // Most Crawled Content.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT post_id, COUNT(*) as crawls, COUNT(DISTINCT crawler_name) as crawlers, MAX(timestamp) as last_crawled
					FROM %i WHERE post_id > 0 AND timestamp >= %s
					GROUP BY post_id ORDER BY crawls DESC LIMIT 10',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					echo '<table class="widefat striped" style="font-size:12px;"><thead><tr><th>' . esc_html__( 'Page', 'arvo-geo' ) . '</th><th>' . esc_html__( 'Crawls', 'arvo-geo' ) . '</th><th>' . esc_html__( 'Crawlers', 'arvo-geo' ) . '</th></tr></thead><tbody>';
					foreach ( $rows as $row ) {
						$title_text = get_the_title( $row->post_id ) ?: '#' . $row->post_id;
						echo '<tr><td>' . esc_html( mb_substr( $title_text, 0, 40 ) ) . '</td><td>' . esc_html( $row->crawls ) . '</td><td>' . esc_html( $row->crawlers ) . '</td></tr>';
					}
					echo '</tbody></table>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8G': // Least Crawled Content.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT ID, post_title FROM %i
					WHERE post_status = %s AND post_type IN (%s,%s)
					AND post_date < DATE_SUB(NOW(), INTERVAL 7 DAY)
					AND ID NOT IN (SELECT DISTINCT post_id FROM %i WHERE post_id > 0)
					ORDER BY post_date DESC LIMIT 10',
					$wpdb->posts,
					'publish',
					'post',
					'page',
					$wpdb->prefix . 'wpgeo_crawler_log'
				) );
				if ( $rows ) {
					echo '<ul style="font-size:13px;">';
					foreach ( $rows as $row ) {
						echo '<li><a href="' . esc_url( get_edit_post_link( $row->ID ) ) . '">' . esc_html( mb_substr( $row->post_title, 0, 50 ) ) . '</a> — <span style="color:#d63638;">0 ' . esc_html__( 'crawls', 'arvo-geo' ) . '</span></li>';
					}
					echo '</ul>';
				} else {
					echo '<p style="color:#00a32a;">' . esc_html__( 'All content has been crawled!', 'arvo-geo' ) . '</p>';
				}
				break;

			case 'CNT': // Content Insights — merged Most + Least Crawled.
				// Most crawled.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$most = $wpdb->get_results( $wpdb->prepare(
					'SELECT post_id, COUNT(*) as crawls FROM %i WHERE post_id > 0 AND timestamp >= %s GROUP BY post_id ORDER BY crawls DESC LIMIT 5',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				echo '<h4 style="margin:0 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;color:var(--wpgeo-color-text-light);">' . esc_html__( 'Most Crawled', 'arvo-geo' ) . '</h4>';
				if ( $most ) {
					$max_c = (int) $most[0]->crawls ?: 1;
					foreach ( $most as $row ) {
						$title_text = get_the_title( $row->post_id ) ?: '#' . $row->post_id;
						$pct = ( $row->crawls / $max_c ) * 100;
						echo '<div style="margin:6px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;margin-bottom:2px;"><span>' . esc_html( mb_substr( $title_text, 0, 40 ) ) . '</span><strong>' . esc_html( $row->crawls ) . '</strong></div>';
						echo '<div style="background:#e5e7eb;border-radius:4px;height:5px;"><div style="background:var(--wpgeo-color-primary);width:' . esc_attr( $pct ) . '%;height:5px;border-radius:4px;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;font-size:12px;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				// Least crawled.
				echo '<h4 style="margin:16px 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;color:var(--wpgeo-color-text-light);border-top:1px solid #e5e7eb;padding-top:12px;">' . esc_html__( 'Never Crawled', 'arvo-geo' ) . '</h4>';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$least = $wpdb->get_results( $wpdb->prepare(
					'SELECT ID, post_title FROM %i WHERE post_status = %s AND post_type IN (%s,%s) AND post_date < DATE_SUB(NOW(), INTERVAL 7 DAY) AND ID NOT IN (SELECT DISTINCT post_id FROM %i WHERE post_id > 0) ORDER BY post_date DESC LIMIT 5',
					$wpdb->posts,
					'publish',
					'post',
					'page',
					$wpdb->prefix . 'wpgeo_crawler_log'
				) );
				if ( $least ) {
					foreach ( $least as $row ) {
						echo '<div style="display:flex;justify-content:space-between;align-items:center;padding:4px 0;font-size:12px;">';
						echo '<a href="' . esc_url( get_edit_post_link( $row->ID ) ) . '" style="color:var(--wpgeo-color-text);">' . esc_html( mb_substr( $row->post_title, 0, 40 ) ) . '</a>';
						echo '<span class="wpgeo-badge wpgeo-badge--unknown">0</span>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:var(--wpgeo-color-active);font-size:12px;font-weight:600;">' . esc_html__( 'All content has been crawled!', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8H': // Hourly Activity Heatmap.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT DAYOFWEEK(timestamp) as dow, HOUR(timestamp) as hr, COUNT(*) as hits
					FROM %i WHERE timestamp >= %s GROUP BY dow, hr',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				$grid = array();
				$max  = 1;
				foreach ( $rows as $r ) {
					$grid[ $r->dow ][ $r->hr ] = (int) $r->hits;
					if ( $r->hits > $max ) $max = (int) $r->hits;
				}
				echo '<svg width="100%" viewBox="0 0 504 154" aria-label="' . esc_attr( $title ) . '">';
				$days = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
				for ( $d = 1; $d <= 7; $d++ ) {
					echo '<text x="0" y="' . esc_attr( ( $d - 1 ) * 20 + 16 ) . '" font-size="10" fill="#666">' . esc_html( $days[ $d - 1 ] ) . '</text>';
					for ( $h = 0; $h < 24; $h++ ) {
						$val = isset( $grid[ $d ][ $h ] ) ? $grid[ $d ][ $h ] : 0;
						$intensity = $max > 0 ? $val / $max : 0;
						$green = (int)( 200 - $intensity * 180 );
						$color = $val > 0 ? "rgb(34," . ( 100 + (int)($intensity * 155) ) . "," . $green . ")" : '#f0f0f1';
						$x = 30 + $h * 20;
						$y = ( $d - 1 ) * 20 + 4;
						echo '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( $y ) . '" width="18" height="18" rx="3" fill="' . esc_attr( $color ) . '"><title>' . esc_html( $days[ $d - 1 ] ) . ' ' . esc_html( $h ) . ':00 — ' . esc_html( $val ) . '</title></rect>';
					}
				}
				echo '</svg>';
				break;

			case '8I': // Crawler Frequency — sparklines per crawler.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_name, date, SUM(hit_count) as hits
					FROM %i WHERE date >= %s GROUP BY crawler_name, date ORDER BY crawler_name, date',
					$wpdb->prefix . 'wpgeo_crawler_daily',
					$cutoff
				) );
				$by_crawler = array();
				foreach ( $rows as $r ) {
					$by_crawler[ $r->crawler_name ][] = (int) $r->hits;
				}
				if ( $by_crawler ) {
					echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;">';
					foreach ( $by_crawler as $name => $data ) {
						$max_v = max( $data ) ?: 1;
						$w = 120; $h_chart = 30;
						$points = array();
						foreach ( $data as $i => $v ) {
							$x = ( $i / max( 1, count( $data ) - 1 ) ) * $w;
							$y = $h_chart - ( $v / $max_v ) * $h_chart;
							$points[] = round( $x, 1 ) . ',' . round( $y, 1 );
						}
						echo '<div style="font-size:11px;"><strong>' . esc_html( $name ) . '</strong>';
						echo '<svg width="' . esc_attr( $w ) . '" height="' . esc_attr( $h_chart ) . '" style="display:block;margin-top:2px;">';
						if ( count( $points ) > 1 ) {
							echo '<polyline points="' . esc_attr( implode( ' ', $points ) ) . '" fill="none" stroke="var(--wpgeo-color-primary)" stroke-width="1.5"/>';
						}
						echo '</svg></div>';
					}
					echo '</div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8J': // GEO Score vs Crawls — scatter.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT l.post_id, COUNT(*) as crawls, COALESCE(pm.meta_value, %s) as geo_score
					FROM %i l
					LEFT JOIN %i pm ON pm.post_id = l.post_id AND pm.meta_key = %s
					WHERE l.post_id > 0 AND l.timestamp >= %s
					GROUP BY l.post_id, pm.meta_value
					ORDER BY crawls DESC LIMIT 50',
					'0',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$wpdb->postmeta,
					'_wpgeo_geo_score',
					$cutoff
				) );
				if ( $rows ) {
					$points = array();
					$max_crawls = 1;
					foreach ( $rows as $r ) {
						$score_val = (int) $r->geo_score;
						$points[] = array( 'score' => $score_val, 'crawls' => (int) $r->crawls );
						if ( $r->crawls > $max_crawls ) $max_crawls = (int) $r->crawls;
					}
					echo '<svg width="300" height="150" viewBox="0 0 300 150" aria-label="' . esc_attr( $title ) . '">';
					echo '<line x1="30" y1="0" x2="30" y2="130" stroke="#e0e0e0"/>';
					echo '<line x1="30" y1="130" x2="300" y2="130" stroke="#e0e0e0"/>';
					echo '<text x="150" y="148" text-anchor="middle" font-size="10" fill="#999">' . esc_html__( 'GEO Score', 'arvo-geo' ) . '</text>';
					foreach ( $points as $p ) {
						$x = 30 + ( $p['score'] / 100 ) * 260;
						$y = 130 - ( $p['crawls'] / $max_crawls ) * 120;
						echo '<circle cx="' . esc_attr( round( $x ) ) . '" cy="' . esc_attr( round( $y ) ) . '" r="4" fill="var(--wpgeo-color-primary)" opacity="0.6"><title>Score: ' . esc_html( $p['score'] ) . ', Crawls: ' . esc_html( $p['crawls'] ) . '</title></circle>';
					}
					echo '</svg>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8K': // Content Type Popularity — horizontal bars.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT content_type, COUNT(*) as hits FROM %i
					WHERE content_type != %s AND timestamp >= %s
					GROUP BY content_type ORDER BY hits DESC LIMIT 8',
					$wpdb->prefix . 'wpgeo_crawler_log',
					'',
					$cutoff
				) );
				if ( $rows ) {
					$max_h = (int) $rows[0]->hits ?: 1;
					foreach ( $rows as $row ) {
						$pct = ( $row->hits / $max_h ) * 100;
						echo '<div style="margin:6px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;"><span>' . esc_html( $row->content_type ) . '</span><span>' . esc_html( $row->hits ) . '</span></div>';
						echo '<div style="background:#e0e0e0;border-radius:3px;height:8px;"><div style="background:var(--wpgeo-color-primary);width:' . esc_attr( $pct ) . '%;height:8px;border-radius:3px;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8L': // Freshness Impact.
				echo '<p style="color:#999;font-size:13px;">' . esc_html__( 'Freshness impact analysis requires at least 30 days of data.', 'arvo-geo' ) . '</p>';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT date) FROM %i WHERE date >= %s', $wpdb->prefix . 'wpgeo_crawler_daily', gmdate( 'Y-m-d', strtotime( '-90 days' ) ) ) );
				if ( $count >= 7 ) {
					$thirty_days_ago = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
					$ninety_days_ago = gmdate( 'Y-m-d', strtotime( '-90 days' ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$recent = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_id IN (SELECT ID FROM %i WHERE post_modified > %s) AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $wpdb->posts, $thirty_days_ago, $thirty_days_ago ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$old    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_id IN (SELECT ID FROM %i WHERE post_modified < %s) AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $wpdb->posts, $ninety_days_ago, $thirty_days_ago ) );
					echo '<div style="display:flex;gap:20px;margin-top:10px;">';
					echo '<div style="text-align:center;flex:1;"><div style="font-size:20px;font-weight:700;color:var(--wpgeo-score-good);">' . esc_html( $recent ) . '</div><div style="font-size:11px;">' . esc_html__( 'Fresh content crawls', 'arvo-geo' ) . '</div></div>';
					echo '<div style="text-align:center;flex:1;"><div style="font-size:20px;font-weight:700;color:var(--wpgeo-score-poor);">' . esc_html( $old ) . '</div><div style="font-size:11px;">' . esc_html__( 'Stale content crawls', 'arvo-geo' ) . '</div></div>';
					echo '</div>';
				}
				break;

			case '8M': // Unknown Bot Detection.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_name, user_agent, COUNT(*) as hits, MIN(timestamp) as first_seen, MAX(timestamp) as last_seen
					FROM %i WHERE is_new_bot = 1 AND timestamp >= %s
					GROUP BY crawler_name, user_agent ORDER BY hits DESC LIMIT 10',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					echo '<table class="widefat striped" style="font-size:11px;"><thead><tr><th>UA</th><th>' . esc_html__( 'Hits', 'arvo-geo' ) . '</th><th>' . esc_html__( 'First Seen', 'arvo-geo' ) . '</th></tr></thead><tbody>';
					foreach ( $rows as $row ) {
						echo '<tr><td><code style="font-size:10px;">' . esc_html( mb_substr( $row->user_agent, 0, 60 ) ) . '</code></td>';
						echo '<td>' . esc_html( $row->hits ) . '</td>';
						echo '<td>' . esc_html( wp_date( 'M j', strtotime( $row->first_seen ) ) ) . '</td></tr>';
					}
					echo '</tbody></table>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No unknown bots detected.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8Q': // AI Referral Traffic.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT source, COUNT(*) as visits, AVG(geo_score) as avg_score
					FROM %i WHERE timestamp >= %s GROUP BY source ORDER BY visits DESC',
					$wpdb->prefix . 'wpgeo_ai_referrals',
					$cutoff
				) );
				if ( $rows ) {
					echo '<table class="widefat striped" style="font-size:12px;"><thead><tr><th>' . esc_html__( 'Source', 'arvo-geo' ) . '</th><th>' . esc_html__( 'Visits', 'arvo-geo' ) . '</th><th>' . esc_html__( 'Avg GEO', 'arvo-geo' ) . '</th></tr></thead><tbody>';
					foreach ( $rows as $row ) {
						echo '<tr><td>' . esc_html( ucfirst( $row->source ) ) . '</td><td>' . esc_html( $row->visits ) . '</td><td>' . esc_html( round( $row->avg_score ) ) . '</td></tr>';
					}
					echo '</tbody></table>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No AI referral traffic detected yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8R': // Access Control Stats.
				$settings = WPGEO_Settings::get_settings();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$total    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $cutoff ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$blocked  = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE was_blocked = 1 AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $cutoff ) );
				$rate     = $total > 0 ? round( ( $blocked / $total ) * 100, 1 ) : 0;

				echo '<div style="display:flex;gap:20px;text-align:center;">';
				echo '<div style="flex:1;"><div style="font-size:24px;font-weight:700;">' . esc_html( $settings['access_mode'] ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Mode', 'arvo-geo' ) . '</div></div>';
				echo '<div style="flex:1;"><div style="font-size:24px;font-weight:700;">' . esc_html( $blocked ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Blocked', 'arvo-geo' ) . '</div></div>';
				echo '<div style="flex:1;"><div style="font-size:24px;font-weight:700;">' . esc_html( $rate . '%' ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Block Rate', 'arvo-geo' ) . '</div></div>';
				echo '</div>';
				break;

			default:
				echo '<p style="color:#999;">' . esc_html__( 'Widget data loading...', 'arvo-geo' ) . '</p>';
		}

		echo '</div>';
	}


	/**
	 * Convert range string to date.
	 *
	 * @param string $range Range string (24h, 7d, 30d, 90d).
	 * @return string Date string Y-m-d.
	 */

	/**
	 * Widget: GEO Score & Status (merged from Overview).
	 */
	private static function render_widget_geo_score() {
		$settings   = WPGEO_Settings::get_settings();
		$score      = WPGEO_Content_Analysis::site_score();
		$color      = WPGEO_Content_Analysis::score_color( $score );
		$radius     = 45;
		$circumf    = 2 * M_PI * $radius;
		$dash       = ( $score / 100 ) * $circumf;
		$gap        = $circumf - $dash;
		$seo_plugin = WPGEO_Settings::detect_seo_plugin();

		$pills = array(
			'Schema'    => $settings['enable_schema'] ? 'pass' : 'fail',
			'llms.txt'  => $settings['enable_llms_txt'] ? 'pass' : 'fail',
			'Meta Tags' => $settings['enable_meta_tags'] ? 'pass' : 'fail',
			'Tracker'   => $settings['enable_tracker'] ? 'pass' : 'fail',
			'Access'    => 'allow_all' !== $settings['access_mode'] ? 'warning' : 'pass',
		);
		?>
		<div style="display:flex;align-items:center;gap:20px;">
			<div style="text-align:center;flex-shrink:0;">
				<svg width="110" height="110" viewBox="0 0 110 110">
					<circle cx="55" cy="55" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke="#e5e7eb" stroke-width="8"/>
					<circle cx="55" cy="55" r="<?php echo esc_attr( $radius ); ?>" fill="none" stroke="<?php echo esc_attr( $color ); ?>" stroke-width="8"
						stroke-dasharray="<?php echo esc_attr( $dash . ' ' . $gap ); ?>"
						stroke-linecap="round" transform="rotate(-90 55 55)"/>
					<text x="55" y="62" text-anchor="middle" font-size="28" font-weight="700" fill="<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $score ); ?></text>
				</svg>
			</div>
			<div>
				<div style="font-weight:600;font-size:14px;margin-bottom:8px;"><?php esc_html_e( 'Global GEO Score', 'arvo-geo' ); ?></div>
				<div style="display:flex;flex-wrap:wrap;gap:6px;">
					<?php foreach ( $pills as $label => $status ) :
						$bg = 'pass' === $status ? '#dcfce7' : ( 'warning' === $status ? '#fef9c3' : '#fee2e2' );
						$fg = 'pass' === $status ? '#166534' : ( 'warning' === $status ? '#854d0e' : '#991b1b' );
						$icon = 'pass' === $status ? '&#10004;' : ( 'warning' === $status ? '&#9679;' : '&#10006;' );
					?>
						<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;background:<?php echo esc_attr( $bg ); ?>;color:<?php echo esc_attr( $fg ); ?>;">
							<?php echo wp_kses( $icon, array() ); ?> <?php echo esc_html( $label ); ?>
						</span>
					<?php endforeach; ?>
					<?php if ( $seo_plugin ) : ?>
						<span style="display:inline-flex;align-items:center;gap:3px;padding:2px 8px;border-radius:12px;font-size:11px;font-weight:600;background:#dbeafe;color:#1e40af;">
							SEO: <?php echo esc_html( $seo_plugin ); ?>
						</span>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Widget: Posts Needing Optimization (merged from Overview).
	 */
	private static function render_widget_posts_optimization() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT p.ID, p.post_title, pm.meta_value AS geo_score
			FROM %i p
			LEFT JOIN %i pm ON p.ID = pm.post_id AND pm.meta_key = %s
			WHERE p.post_status = %s AND p.post_type IN (%s,%s)
			ORDER BY CAST(COALESCE(pm.meta_value, %s) AS UNSIGNED) ASC
			LIMIT 8',
			$wpdb->posts,
			$wpdb->postmeta,
			'_wpgeo_geo_score',
			'publish',
			'post',
			'page',
			'0'
		) );

		if ( empty( $rows ) ) {
			echo '<p style="color:#999;">' . esc_html__( 'No posts found.', 'arvo-geo' ) . '</p>';
			return;
		}

		foreach ( $rows as $p ) {
			$ps = (int) $p->geo_score;
			// Recalculate stale scores on the fly and persist.
			if ( 0 === $ps ) {
				$fresh = WPGEO_Content_Analysis::calculate_score( $p->ID );
				$ps    = $fresh['total'];
				update_post_meta( $p->ID, '_wpgeo_geo_score', $ps );
			}
			$pc  = WPGEO_Content_Analysis::score_color( $ps );
			$pct = min( 100, $ps );
			echo '<div style="display:flex;align-items:center;gap:10px;padding:5px 0;border-bottom:1px solid #f0f0f1;font-size:12px;">';
			echo '<div style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '" style="color:var(--wpgeo-color-text);">' . esc_html( mb_substr( $p->post_title, 0, 35 ) ) . '</a></div>';
			echo '<div style="width:60px;background:#e5e7eb;border-radius:4px;height:6px;"><div style="background:' . esc_attr( $pc ) . ';width:' . esc_attr( $pct ) . '%;height:6px;border-radius:4px;"></div></div>';
			echo '<div style="width:30px;text-align:right;font-weight:700;color:' . esc_attr( $pc ) . ';">' . esc_html( $ps ) . '</div>';
			echo '</div>';
		}
	}

	/**
	 * Widget: Score Distribution (merged from Overview).
	 */
	private static function render_widget_score_distribution() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$all_scores = $wpdb->get_col( $wpdb->prepare(
			'SELECT COALESCE(pm.meta_value, %s)
			FROM %i p
			LEFT JOIN %i pm ON p.ID = pm.post_id AND pm.meta_key = %s
			WHERE p.post_status = %s AND p.post_type IN (%s,%s)',
			'0',
			$wpdb->posts,
			$wpdb->postmeta,
			'_wpgeo_geo_score',
			'publish',
			'post',
			'page'
		) );

		$dist = array( 'excellent' => 0, 'good' => 0, 'poor' => 0 );
		foreach ( $all_scores as $s ) {
			$s = (int) $s;
			if ( $s >= 70 ) { $dist['excellent']++; }
			elseif ( $s >= 40 ) { $dist['good']++; }
			else { $dist['poor']++; }
		}
		$total = array_sum( $dist ) ?: 1;

		$bars = array(
			array( __( 'Excellent (70-100)', 'arvo-geo' ), $dist['excellent'], '#22c55e' ),
			array( __( 'Good (40-69)', 'arvo-geo' ), $dist['good'], '#eab308' ),
			array( __( 'Poor (0-39)', 'arvo-geo' ), $dist['poor'], '#ef4444' ),
		);

		foreach ( $bars as $bar ) {
			$pct = round( ( $bar[1] / $total ) * 100 );
			echo '<div style="margin-bottom:10px;">';
			echo '<div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:2px;"><span>' . esc_html( $bar[0] ) . '</span><strong>' . esc_html( $bar[1] ) . '</strong></div>';
			echo '<div style="background:#e5e7eb;border-radius:4px;height:8px;"><div style="background:' . esc_attr( $bar[2] ) . ';height:8px;width:' . esc_attr( $pct ) . '%;border-radius:4px;transition:width 0.5s;"></div></div>';
			echo '</div>';
		}
	}

	private static function range_to_date( $range ) {
		if ( 'all' === $range ) {
			return '2000-01-01';
		}
		$days = self::range_to_days( $range );
		return gmdate( 'Y-m-d', strtotime( "-{$days} days" ) );
	}

	/**
	 * Convert range string to number of days.
	 *
	 * @param string $range Range string.
	 * @return int Days.
	 */
	private static function range_to_days( $range ) {
		if ( 'all' === $range ) {
			// Approximate: use days since first log entry or 365.
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$first = $wpdb->get_var( $wpdb->prepare( 'SELECT MIN(timestamp) FROM %i', $wpdb->prefix . 'wpgeo_crawler_log' ) );
			if ( $first ) {
				return max( 1, (int) ( ( time() - strtotime( $first ) ) / DAY_IN_SECONDS ) );
			}
			return 1;
		}
		$map = array( '24h' => 1, '7d' => 7, '30d' => 30, '90d' => 90 );
		return isset( $map[ $range ] ) ? $map[ $range ] : 30;
	}

	/**
	 * AJAX handler for widget data (for future Pro widgets).
	 */
	public function ajax_widget() {
		check_ajax_referer( 'wpgeo_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'arvo-geo' ) );
		}

		$widget = isset( $_POST['widget'] ) ? sanitize_text_field( wp_unslash( $_POST['widget'] ) ) : '';
		$range  = isset( $_POST['range'] ) ? sanitize_text_field( wp_unslash( $_POST['range'] ) ) : '30d';
		$ranges = array( '24h', '7d', '30d', '90d' );
		if ( ! in_array( $range, $ranges, true ) ) {
			$range = '30d';
		}

		ob_start();
		switch ( $widget ) {
			case 'GEO':
				self::render_widget_geo_score();
				break;
			case 'OPT':
				self::render_widget_posts_optimization();
				break;
			case 'DST':
				self::render_widget_score_distribution();
				break;
			case '8A':
				self::render_widget_kpi_content( $range );
				break;
			case '8B':
				self::render_widget_leaderboard_content( $range );
				break;
			case '8N':
				self::render_widget_feed_content();
				break;
			default:
				self::render_pro_widget_content( $widget, $range );
				break;
		}
		$html = ob_get_clean();

		wp_send_json_success( array( 'html' => $html ) );
	}

	/**
	 * Render KPI content only (no card wrapper).
	 *
	 * @param string $range Time range.
	 */
	private static function render_widget_kpi_content( $range ) {
		global $wpdb;
		$since = self::range_to_date( $range );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT COUNT(*) AS total, COUNT(DISTINCT crawler_name) AS crawlers, COUNT(DISTINCT post_id) AS pages FROM %i WHERE timestamp >= %s',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$since
		) );

		$total    = $row ? (int) $row->total : 0;
		$crawlers = $row ? (int) $row->crawlers : 0;
		$pages    = $row ? (int) $row->pages : 0;
		$days     = max( 1, self::range_to_days( $range ) );
		$avg      = round( $total / $days );
		?>
		<div class="wpgeo-kpi-grid">
			<div class="wpgeo-kpi">
				<div class="wpgeo-kpi-value"><?php echo esc_html( number_format_i18n( $total ) ); ?></div>
				<div class="wpgeo-kpi-label"><?php esc_html_e( 'Total Crawls', 'arvo-geo' ); ?></div>
			</div>
			<div class="wpgeo-kpi">
				<div class="wpgeo-kpi-value"><?php echo esc_html( $crawlers ); ?></div>
				<div class="wpgeo-kpi-label"><?php esc_html_e( 'Active Crawlers', 'arvo-geo' ); ?></div>
			</div>
			<div class="wpgeo-kpi">
				<div class="wpgeo-kpi-value"><?php echo esc_html( number_format_i18n( $pages ) ); ?></div>
				<div class="wpgeo-kpi-label"><?php esc_html_e( 'Pages Discovered', 'arvo-geo' ); ?></div>
			</div>
			<div class="wpgeo-kpi">
				<div class="wpgeo-kpi-value"><?php echo esc_html( $avg ); ?></div>
				<div class="wpgeo-kpi-label"><?php esc_html_e( 'Avg / Day', 'arvo-geo' ); ?></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render leaderboard content only (no card wrapper).
	 *
	 * @param string $range Time range.
	 */
	private static function render_widget_leaderboard_content( $range ) {
		global $wpdb;
		$since = self::range_to_date( $range );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT crawler_name, crawler_company, COUNT(*) AS hits FROM %i WHERE timestamp >= %s GROUP BY crawler_name, crawler_company ORDER BY hits DESC LIMIT 5',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$since
		) );

		if ( empty( $rows ) ) {
			echo '<p style="color:#999;">' . esc_html__( 'No crawler data yet.', 'arvo-geo' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped" style="border:none;">
			<tbody>
			<?php foreach ( $rows as $row ) :
				$company_key = strtolower( str_replace( ' ', '', $row->crawler_company ) );
			?>
				<tr>
					<td style="padding:6px 8px;">
						<span class="wpgeo-company-dot" style="background:var(--wpgeo-color-<?php echo esc_attr( $company_key ); ?>, var(--wpgeo-color-unknown));"></span>
					</td>
					<td style="padding:6px 8px;"><strong><?php echo esc_html( $row->crawler_name ); ?></strong></td>
					<td style="padding:6px 8px;color:#999;font-size:12px;"><?php echo esc_html( $row->crawler_company ); ?></td>
					<td style="padding:6px 8px;text-align:right;font-weight:600;"><?php echo esc_html( number_format_i18n( $row->hits ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render activity feed content only (no card wrapper).
	 */
	private static function render_widget_feed_content() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT crawler_name, crawler_company, url_path, timestamp, http_status FROM %i WHERE timestamp >= %s ORDER BY timestamp DESC LIMIT 10',
			$wpdb->prefix . 'wpgeo_crawler_log',
			gmdate( 'Y-m-d', strtotime( '-7 days' ) )
		) );

		if ( empty( $rows ) ) {
			echo '<p style="color:#999;">' . esc_html__( 'No recent activity.', 'arvo-geo' ) . '</p>';
			return;
		}
		?>
		<div class="wpgeo-feed-list">
			<?php foreach ( $rows as $row ) : ?>
				<div class="wpgeo-feed-item">
					<span class="wpgeo-feed-crawler"><?php echo esc_html( $row->crawler_name ); ?></span>
					<span class="wpgeo-feed-path"><?php echo esc_html( $row->url_path ); ?></span>
					<span class="wpgeo-feed-time"><?php echo esc_html( human_time_diff( strtotime( $row->timestamp ), time() ) ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render any pro widget content by ID (no card wrapper).
	 *
	 * @param string $widget Widget ID.
	 * @param string $range  Time range.
	 */
	private static function render_pro_widget_content( $widget, $range ) {
		global $wpdb;
		$cutoff       = self::range_to_date( $range );

		switch ( $widget ) {
			case '8C': // Crawl Volume Timeline.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT DATE(timestamp) AS date, crawler_company, COUNT(*) as hits FROM %i WHERE timestamp >= %s GROUP BY DATE(timestamp), crawler_company ORDER BY date',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					$dates = array();
					foreach ( $rows as $r ) { $dates[ $r->date ][ $r->crawler_company ] = (int) $r->hits; }
					$max = 1;
					foreach ( $dates as $d ) { $s = array_sum( $d ); if ( $s > $max ) $max = $s; }
					$w = max( 300, count( $dates ) * 20 );
					echo '<div style="overflow-x:auto;"><svg width="' . absint( $w ) . '" height="150">';
					$i = 0; $bar_w = max( 4, ( $w / count( $dates ) ) - 2 );
					foreach ( $dates as $d => $companies ) {
						$h = ( array_sum( $companies ) / $max ) * 130;
						$x = $i * ( $bar_w + 2 );
						echo '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( 140 - $h ) . '" width="' . esc_attr( $bar_w ) . '" height="' . esc_attr( $h ) . '" fill="var(--wpgeo-color-primary)" rx="3" opacity="0.85"><title>' . esc_html( $d . ': ' . array_sum( $companies ) ) . '</title></rect>';
						$i++;
					}
					echo '</svg></div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8D': // Company Market Share.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_company, SUM(hit_count) as hits FROM %i WHERE date >= %s GROUP BY crawler_company ORDER BY hits DESC',
					$wpdb->prefix . 'wpgeo_crawler_daily',
					$cutoff
				) );
				if ( $rows ) {
					$total = array_sum( wp_list_pluck( $rows, 'hits' ) );
					$angle = 0;
					echo '<div style="display:flex;gap:20px;align-items:center;">';
					echo '<svg width="120" height="120" viewBox="-60 -60 120 120">';
					foreach ( $rows as $ci => $row ) {
						$pct = $row->hits / $total; $a1 = $angle; $angle += $pct * 360; $a2 = $angle;
						$r = 50; $la = ( $a2 - $a1 > 180 ) ? 1 : 0;
						$x1 = $r * cos( deg2rad( $a1 - 90 ) ); $y1 = $r * sin( deg2rad( $a1 - 90 ) );
						$x2 = $r * cos( deg2rad( $a2 - 90 ) ); $y2 = $r * sin( deg2rad( $a2 - 90 ) );
						$key = strtolower( str_replace( ' ', '', $row->crawler_company ) );
						echo '<path d="M0,0 L' . esc_attr( round( $x1, 2 ) ) . ',' . esc_attr( round( $y1, 2 ) ) . ' A' . esc_attr( $r ) . ',' . esc_attr( $r ) . ' 0 ' . esc_attr( $la ) . ',1 ' . esc_attr( round( $x2, 2 ) ) . ',' . esc_attr( round( $y2, 2 ) ) . ' Z" fill="var(--wpgeo-color-' . esc_attr( $key ) . ', var(--wpgeo-color-unknown))"><title>' . esc_html( $row->crawler_company . ': ' . round( $pct * 100 ) . '%' ) . '</title></path>';
					}
					echo '<circle cx="0" cy="0" r="25" fill="white"/></svg>';
					echo '<div style="font-size:12px;line-height:1.8;">';
					foreach ( $rows as $row ) {
						$key = strtolower( str_replace( ' ', '', $row->crawler_company ) );
						echo '<div><span class="wpgeo-company-dot" style="background:var(--wpgeo-color-' . esc_attr( $key ) . ', var(--wpgeo-color-unknown));margin-right:6px;"></span>' . esc_html( $row->crawler_company ) . ' <strong>' . esc_html( round( $row->hits / $total * 100 ) ) . '%</strong></div>';
					}
					echo '</div></div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8E': // Crawler Type Breakdown.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_type, COUNT(*) as hits, COUNT(DISTINCT crawler_name) as crawlers FROM %i WHERE timestamp >= %s GROUP BY crawler_type ORDER BY hits DESC',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					echo '<div style="display:flex;gap:12px;flex-wrap:wrap;">';
					foreach ( $rows as $row ) {
						$badge = 'wpgeo-badge--' . esc_attr( $row->crawler_type );
						echo '<div style="flex:1;min-width:100px;text-align:center;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;">';
						echo '<div style="font-size:22px;font-weight:700;">' . esc_html( number_format_i18n( $row->hits ) ) . '</div>';
						echo '<span class="wpgeo-badge ' . esc_attr( $badge ) . '" style="margin-top:6px;">' . esc_html( ucfirst( $row->crawler_type ) ) . '</span>';
						echo '<div style="font-size:11px;color:#999;margin-top:4px;">' . esc_html( $row->crawlers ) . ' ' . esc_html__( 'crawlers', 'arvo-geo' ) . '</div>';
						echo '</div>';
					}
					echo '</div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8F': // Most Crawled Content.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT post_id, COUNT(*) as crawls, COUNT(DISTINCT crawler_name) as crawlers FROM %i WHERE post_id > 0 AND timestamp >= %s GROUP BY post_id ORDER BY crawls DESC LIMIT 10',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					$max_c = (int) $rows[0]->crawls ?: 1;
					foreach ( $rows as $row ) {
						$title_text = get_the_title( $row->post_id ) ?: '#' . $row->post_id;
						$pct = ( $row->crawls / $max_c ) * 100;
						echo '<div style="margin:8px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;margin-bottom:2px;"><span>' . esc_html( mb_substr( $title_text, 0, 40 ) ) . '</span><strong>' . esc_html( $row->crawls ) . '</strong></div>';
						echo '<div style="background:#e5e7eb;border-radius:4px;height:6px;"><div style="background:var(--wpgeo-color-primary);width:' . esc_attr( $pct ) . '%;height:6px;border-radius:4px;transition:width 0.5s;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8G': // Least Crawled Content.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT ID, post_title FROM %i WHERE post_status = %s AND post_type IN (%s,%s) AND post_date < DATE_SUB(NOW(), INTERVAL 7 DAY) AND ID NOT IN (SELECT DISTINCT post_id FROM %i WHERE post_id > 0) ORDER BY post_date DESC LIMIT 10',
					$wpdb->posts,
					'publish',
					'post',
					'page',
					$wpdb->prefix . 'wpgeo_crawler_log'
				) );
				if ( $rows ) {
					foreach ( $rows as $row ) {
						echo '<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f0f0f1;font-size:13px;">';
						echo '<a href="' . esc_url( get_edit_post_link( $row->ID ) ) . '" style="color:var(--wpgeo-color-text);">' . esc_html( mb_substr( $row->post_title, 0, 45 ) ) . '</a>';
						echo '<span class="wpgeo-badge wpgeo-badge--unknown">0 crawls</span>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:var(--wpgeo-color-active);font-weight:600;">' . esc_html__( 'All content has been crawled!', 'arvo-geo' ) . '</p>';
				}
				break;

			case 'CNT': // Content Insights — merged Most + Least Crawled.
				// Most crawled.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$most = $wpdb->get_results( $wpdb->prepare(
					'SELECT post_id, COUNT(*) as crawls FROM %i WHERE post_id > 0 AND timestamp >= %s GROUP BY post_id ORDER BY crawls DESC LIMIT 5',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				echo '<h4 style="margin:0 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;color:var(--wpgeo-color-text-light);">' . esc_html__( 'Most Crawled', 'arvo-geo' ) . '</h4>';
				if ( $most ) {
					$max_c = (int) $most[0]->crawls ?: 1;
					foreach ( $most as $row ) {
						$title_text = get_the_title( $row->post_id ) ?: '#' . $row->post_id;
						$pct = ( $row->crawls / $max_c ) * 100;
						echo '<div style="margin:6px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;margin-bottom:2px;"><span>' . esc_html( mb_substr( $title_text, 0, 40 ) ) . '</span><strong>' . esc_html( $row->crawls ) . '</strong></div>';
						echo '<div style="background:#e5e7eb;border-radius:4px;height:5px;"><div style="background:var(--wpgeo-color-primary);width:' . esc_attr( $pct ) . '%;height:5px;border-radius:4px;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;font-size:12px;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				// Least crawled.
				echo '<h4 style="margin:16px 0 8px;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;color:var(--wpgeo-color-text-light);border-top:1px solid #e5e7eb;padding-top:12px;">' . esc_html__( 'Never Crawled', 'arvo-geo' ) . '</h4>';
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$least = $wpdb->get_results( $wpdb->prepare(
					'SELECT ID, post_title FROM %i WHERE post_status = %s AND post_type IN (%s,%s) AND post_date < DATE_SUB(NOW(), INTERVAL 7 DAY) AND ID NOT IN (SELECT DISTINCT post_id FROM %i WHERE post_id > 0) ORDER BY post_date DESC LIMIT 5',
					$wpdb->posts,
					'publish',
					'post',
					'page',
					$wpdb->prefix . 'wpgeo_crawler_log'
				) );
				if ( $least ) {
					foreach ( $least as $row ) {
						echo '<div style="display:flex;justify-content:space-between;align-items:center;padding:4px 0;font-size:12px;">';
						echo '<a href="' . esc_url( get_edit_post_link( $row->ID ) ) . '" style="color:var(--wpgeo-color-text);">' . esc_html( mb_substr( $row->post_title, 0, 40 ) ) . '</a>';
						echo '<span class="wpgeo-badge wpgeo-badge--unknown">0</span>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:var(--wpgeo-color-active);font-size:12px;font-weight:600;">' . esc_html__( 'All content has been crawled!', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8H': // Hourly Activity Heatmap.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT DAYOFWEEK(timestamp) as dow, HOUR(timestamp) as hr, COUNT(*) as hits FROM %i WHERE timestamp >= %s GROUP BY dow, hr',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				$grid = array(); $max = 1;
				foreach ( $rows as $r ) { $grid[ $r->dow ][ $r->hr ] = (int) $r->hits; if ( $r->hits > $max ) $max = (int) $r->hits; }
				echo '<svg width="100%" viewBox="0 0 504 154">';
				$days = array( 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat' );
				for ( $d = 1; $d <= 7; $d++ ) {
					echo '<text x="0" y="' . esc_attr( ( $d - 1 ) * 20 + 16 ) . '" font-size="10" fill="#666">' . esc_html( $days[ $d - 1 ] ) . '</text>';
					for ( $h = 0; $h < 24; $h++ ) {
						$val = isset( $grid[ $d ][ $h ] ) ? $grid[ $d ][ $h ] : 0;
						$intensity = $max > 0 ? $val / $max : 0;
						$green = (int)( 200 - $intensity * 180 );
						$color = $val > 0 ? "rgb(34," . ( 100 + (int)($intensity * 155) ) . "," . $green . ")" : '#f0f0f1';
						$x = 30 + $h * 20; $y = ( $d - 1 ) * 20 + 4;
						echo '<rect x="' . esc_attr( $x ) . '" y="' . esc_attr( $y ) . '" width="18" height="18" rx="3" fill="' . esc_attr( $color ) . '"><title>' . esc_html( $days[ $d - 1 ] . ' ' . $h . ':00 — ' . $val ) . '</title></rect>';
					}
				}
				echo '</svg>';
				break;

			case '8I': // Crawler Frequency — sparklines.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_name, date, SUM(hit_count) as hits FROM %i WHERE date >= %s GROUP BY crawler_name, date ORDER BY crawler_name, date',
					$wpdb->prefix . 'wpgeo_crawler_daily',
					$cutoff
				) );
				$by_crawler = array();
				foreach ( $rows as $r ) { $by_crawler[ $r->crawler_name ][] = (int) $r->hits; }
				if ( $by_crawler ) {
					echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;">';
					foreach ( $by_crawler as $name => $data ) {
						$max_v = max( $data ) ?: 1; $w = 120; $h_c = 30;
						$pts = array();
						foreach ( $data as $i => $v ) {
							$x = ( $i / max( 1, count( $data ) - 1 ) ) * $w;
							$y = $h_c - ( $v / $max_v ) * $h_c;
							$pts[] = round( $x, 1 ) . ',' . round( $y, 1 );
						}
						echo '<div style="font-size:11px;"><strong>' . esc_html( $name ) . '</strong>';
						echo '<svg width="' . esc_attr( $w ) . '" height="' . esc_attr( $h_c ) . '" style="display:block;margin-top:4px;">';
						if ( count( $pts ) > 1 ) { echo '<polyline points="' . esc_attr( implode( ' ', $pts ) ) . '" fill="none" stroke="var(--wpgeo-color-primary)" stroke-width="2" stroke-linecap="round"/>'; }
						echo '</svg></div>';
					}
					echo '</div>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8J': // GEO Score vs Crawls — scatter.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT l.post_id, COUNT(*) as crawls, COALESCE(pm.meta_value, %s) as geo_score FROM %i l LEFT JOIN %i pm ON pm.post_id = l.post_id AND pm.meta_key = %s WHERE l.post_id > 0 AND l.timestamp >= %s GROUP BY l.post_id, pm.meta_value ORDER BY crawls DESC LIMIT 50',
					'0',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$wpdb->postmeta,
					'_wpgeo_geo_score',
					$cutoff
				) );
				if ( $rows ) {
					$max_crawls = 1;
					foreach ( $rows as $r ) { if ( $r->crawls > $max_crawls ) $max_crawls = (int) $r->crawls; }
					echo '<svg width="100%" viewBox="0 0 300 150" style="max-width:300px;">';
					echo '<line x1="30" y1="0" x2="30" y2="130" stroke="#e5e7eb"/>';
					echo '<line x1="30" y1="130" x2="300" y2="130" stroke="#e5e7eb"/>';
					echo '<text x="150" y="148" text-anchor="middle" font-size="10" fill="#999">' . esc_html__( 'GEO Score', 'arvo-geo' ) . '</text>';
					foreach ( $rows as $r ) {
						$x = 30 + ( (int) $r->geo_score / 100 ) * 260;
						$y = 130 - ( (int) $r->crawls / $max_crawls ) * 120;
						echo '<circle cx="' . esc_attr( round( $x ) ) . '" cy="' . esc_attr( round( $y ) ) . '" r="5" fill="var(--wpgeo-color-primary)" opacity="0.5"><title>Score: ' . esc_html( $r->geo_score ) . ', Crawls: ' . esc_html( $r->crawls ) . '</title></circle>';
					}
					echo '</svg>';
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8K': // Content Type Popularity.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT content_type, COUNT(*) as hits FROM %i WHERE content_type != %s AND timestamp >= %s GROUP BY content_type ORDER BY hits DESC LIMIT 8',
					$wpdb->prefix . 'wpgeo_crawler_log',
					'',
					$cutoff
				) );
				if ( $rows ) {
					$max_h = (int) $rows[0]->hits ?: 1;
					foreach ( $rows as $row ) {
						$pct = ( $row->hits / $max_h ) * 100;
						echo '<div style="margin:8px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;margin-bottom:2px;"><span>' . esc_html( $row->content_type ) . '</span><strong>' . esc_html( $row->hits ) . '</strong></div>';
						echo '<div style="background:#e5e7eb;border-radius:4px;height:6px;"><div style="background:var(--wpgeo-color-active);width:' . esc_attr( $pct ) . '%;height:6px;border-radius:4px;transition:width 0.5s;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No data yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8L': // Freshness Impact.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$count = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT date) FROM %i WHERE date >= %s', $wpdb->prefix . 'wpgeo_crawler_daily', gmdate( 'Y-m-d', strtotime( '-90 days' ) ) ) );
				if ( $count >= 7 ) {
					$thirty = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
					$ninety = gmdate( 'Y-m-d', strtotime( '-90 days' ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$recent = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_id IN (SELECT ID FROM %i WHERE post_modified > %s) AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $wpdb->posts, $thirty, $thirty ) );
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$old    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE post_id IN (SELECT ID FROM %i WHERE post_modified < %s) AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $wpdb->posts, $ninety, $thirty ) );
					echo '<div style="display:flex;gap:16px;">';
					echo '<div style="flex:1;text-align:center;padding:14px;background:#f0fdf4;border-radius:8px;border:1px solid #bbf7d0;"><div style="font-size:22px;font-weight:700;color:var(--wpgeo-score-good);">' . esc_html( $recent ) . '</div><div style="font-size:11px;color:#166534;">' . esc_html__( 'Fresh content crawls', 'arvo-geo' ) . '</div></div>';
					echo '<div style="flex:1;text-align:center;padding:14px;background:#fef2f2;border-radius:8px;border:1px solid #fecaca;"><div style="font-size:22px;font-weight:700;color:var(--wpgeo-score-poor);">' . esc_html( $old ) . '</div><div style="font-size:11px;color:#991b1b;">' . esc_html__( 'Stale content crawls', 'arvo-geo' ) . '</div></div>';
					echo '</div>';
				} else {
					echo '<p style="color:#999;font-size:13px;">' . esc_html__( 'Requires at least 7 days of data.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8M': // Unknown Bot Detection.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT crawler_name, user_agent, COUNT(*) as hits, MIN(timestamp) as first_seen FROM %i WHERE is_new_bot = 1 AND timestamp >= %s GROUP BY crawler_name, user_agent ORDER BY hits DESC LIMIT 10',
					$wpdb->prefix . 'wpgeo_crawler_log',
					$cutoff
				) );
				if ( $rows ) {
					foreach ( $rows as $row ) {
						echo '<div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f0f0f1;font-size:12px;">';
						echo '<code style="font-size:10px;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:block;">' . esc_html( mb_substr( $row->user_agent, 0, 60 ) ) . '</code>';
						echo '<div style="text-align:right;white-space:nowrap;"><strong>' . esc_html( $row->hits ) . '</strong> <span style="color:#999;">hits</span></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:var(--wpgeo-color-active);">' . esc_html__( 'No unknown bots detected.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8Q': // AI Referral Traffic.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( $wpdb->prepare(
					'SELECT source, COUNT(*) as visits, AVG(geo_score) as avg_score FROM %i WHERE timestamp >= %s GROUP BY source ORDER BY visits DESC',
					$wpdb->prefix . 'wpgeo_ai_referrals',
					$cutoff
				) );
				if ( $rows ) {
					$max_v = (int) $rows[0]->visits ?: 1;
					foreach ( $rows as $row ) {
						$pct = ( $row->visits / $max_v ) * 100;
						echo '<div style="margin:8px 0;font-size:12px;">';
						echo '<div style="display:flex;justify-content:space-between;margin-bottom:2px;"><span style="font-weight:600;">' . esc_html( ucfirst( $row->source ) ) . '</span><span>' . esc_html( $row->visits ) . ' visits &middot; GEO ' . esc_html( round( $row->avg_score ) ) . '</span></div>';
						echo '<div style="background:#e5e7eb;border-radius:4px;height:6px;"><div style="background:var(--wpgeo-color-primary);width:' . esc_attr( $pct ) . '%;height:6px;border-radius:4px;"></div></div>';
						echo '</div>';
					}
				} else {
					echo '<p style="color:#999;">' . esc_html__( 'No AI referral traffic detected yet.', 'arvo-geo' ) . '</p>';
				}
				break;

			case '8R': // Access Control Stats.
				$ac_settings = WPGEO_Settings::get_settings();
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$total_r = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $cutoff ) );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$blocked = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE was_blocked = 1 AND timestamp >= %s', $wpdb->prefix . 'wpgeo_crawler_log', $cutoff ) );
				$rate    = $total_r > 0 ? round( ( $blocked / $total_r ) * 100, 1 ) : 0;
				$mode_labels = array( 'allow_all' => 'Allow All', 'block_all' => 'Block All', 'selective' => 'Selective' );
				$mode_label  = $mode_labels[ $ac_settings['access_mode'] ] ?? $ac_settings['access_mode'];
				echo '<div style="display:flex;gap:12px;flex-wrap:wrap;">';
				echo '<div style="flex:1;min-width:80px;text-align:center;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;"><div style="font-size:14px;font-weight:700;">' . esc_html( $mode_label ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Mode', 'arvo-geo' ) . '</div></div>';
				echo '<div style="flex:1;min-width:80px;text-align:center;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;"><div style="font-size:22px;font-weight:700;color:var(--wpgeo-color-error);">' . esc_html( $blocked ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Blocked', 'arvo-geo' ) . '</div></div>';
				echo '<div style="flex:1;min-width:80px;text-align:center;padding:14px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;"><div style="font-size:22px;font-weight:700;">' . esc_html( $rate . '%' ) . '</div><div style="font-size:11px;color:#999;">' . esc_html__( 'Block Rate', 'arvo-geo' ) . '</div></div>';
				echo '</div>';
				break;

			default:
				echo '<p style="color:#999;">' . esc_html__( 'No data available.', 'arvo-geo' ) . '</p>';
		}
	}
}

new WPGEO_Dashboard();
