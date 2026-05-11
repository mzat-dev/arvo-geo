<?php
/**
 * Admin Bar Indicator class.
 *
 * Shows GEO score and recent crawler activity in the
 * WordPress admin bar (backend and frontend for admins).
 *
 * @package Arvo_GEO
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPGEO_Admin_Bar {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 100 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_admin_bar_css' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_bar_css' ) );
	}

	/**
	 * Add the GEO score node to the admin bar.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar object.
	 */
	public function add_admin_bar_node( $admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Calculate score.
		$score = 0;
		$label = '';

		if ( is_singular() && ! is_admin() ) {
			$post_id    = get_queried_object_id();
			$score_data = WPGEO_Content_Analysis::calculate_score( $post_id );
			$score      = $score_data['total'];
			$label      = sprintf( 'GEO: %d', $score );
		} else {
			$score = WPGEO_Content_Analysis::site_score();
			$label = sprintf( 'GEO: %d', $score );
		}

		// Color indicator.
		if ( $score >= 70 ) {
			$icon = '<span class="wpgeo-bar-dot wpgeo-bar-good"></span>';
		} elseif ( $score >= 40 ) {
			$icon = '<span class="wpgeo-bar-dot wpgeo-bar-ok"></span>';
		} else {
			$icon = '<span class="wpgeo-bar-dot wpgeo-bar-poor"></span>';
		}

		$admin_bar->add_node( array(
			'id'    => 'wpgeo-score',
			'title' => $icon . ' ' . $label,
			'href'  => admin_url( 'admin.php?page=arvo-geo' ),
		) );

		// Submenu: today's crawls.
		global $wpdb;
		$today = gmdate( 'Y-m-d' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$crawls_today = (int) $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM %i WHERE DATE(timestamp) = %s',
			$wpdb->prefix . 'wpgeo_crawler_log',
			$today
		) );

		$admin_bar->add_node( array(
			'id'     => 'wpgeo-crawls-today',
			'parent' => 'wpgeo-score',
			// translators: %d is the number of AI crawls today.
			'title'  => sprintf( __( 'AI Crawls Today: %d', 'arvo-geo' ), $crawls_today ),
			'href'   => admin_url( 'admin.php?page=arvo-geo' ),
		) );

		// Last crawler.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$last = $wpdb->get_row( $wpdb->prepare(
			'SELECT crawler_name, timestamp FROM %i WHERE timestamp >= %s ORDER BY timestamp DESC LIMIT 1',
			$wpdb->prefix . 'wpgeo_crawler_log',
			gmdate( 'Y-m-d', strtotime( '-7 days' ) )
		) );
		if ( $last ) {
			$ago = human_time_diff( strtotime( $last->timestamp ), current_time( 'timestamp', true ) );
			$admin_bar->add_node( array(
				'id'     => 'wpgeo-last-crawler',
				'parent' => 'wpgeo-score',
				// translators: %1$s is the crawler name, %2$s is the time elapsed.
				'title'  => sprintf( __( 'Last: %1$s (%2$s ago)', 'arvo-geo' ), esc_html( $last->crawler_name ), $ago ),
				'href'   => admin_url( 'admin.php?page=arvo-geo' ),
			) );
		}

		// Link to dashboard.
		$admin_bar->add_node( array(
			'id'     => 'wpgeo-dashboard-link',
			'parent' => 'wpgeo-score',
			'title'  => __( 'Open Dashboard', 'arvo-geo' ),
			'href'   => admin_url( 'admin.php?page=arvo-geo' ),
		) );
	}

	/**
	 * Enqueue admin bar CSS via wp_add_inline_style.
	 */
	public function enqueue_admin_bar_css() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$css = '.wpgeo-bar-dot {'
			. 'display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px;vertical-align:middle;'
			. '}'
			. '.wpgeo-bar-good{background:#00a32a;}'
			. '.wpgeo-bar-ok{background:#dba617;}'
			. '.wpgeo-bar-poor{background:#d63638;}';

		wp_add_inline_style( 'admin-bar', $css );
	}
}

new WPGEO_Admin_Bar();
