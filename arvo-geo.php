<?php
/**
 * Plugin Name:       Arvo GEO — AI SEO Toolkit (GPTBot, llms.txt, AI schema)
 * Plugin URI:        https://arvogeo.com
 * Description:       Generative Engine Optimization (GEO) for WordPress. Optimize your content for AI search engines, control AI crawler access, and track bot activity across ChatGPT, Perplexity, Gemini, and Claude.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Arvo GEO <hello@arvogeo.com>
 * Author URI:        https://www.mzat.dev/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       arvo-geo
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin constants.
 */
define( 'WPGEO_VERSION', '1.0.0' );
define( 'WPGEO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPGEO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPGEO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Plugin activation.
 */
function wpgeo_activate() {
	// Ensure default settings exist.
	if ( false === get_option( 'wpgeo_settings' ) ) {
		add_option( 'wpgeo_settings', WPGEO_Settings::get_defaults() );
	}

	// Create custom database tables.
	wpgeo_create_tables();

	// Generate tracker salt.
	if ( ! get_option( 'wpgeo_tracker_salt' ) ) {
		$salt = wp_generate_password( 64, true, true );
		add_option( 'wpgeo_tracker_salt', $salt );
	}

	// Generate llms.txt.
	WPGEO_Llms_Txt::write_file();

	// Schedule daily maintenance cron.
	if ( ! wp_next_scheduled( 'wpgeo_daily_maintenance' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 03:00:00 UTC' ), 'daily', 'wpgeo_daily_maintenance' );
	}

	// Schedule weekly llms.txt regeneration.
	if ( ! wp_next_scheduled( 'wpgeo_llms_txt_regen' ) ) {
		wp_schedule_event( strtotime( 'tomorrow 04:00:00 UTC' ), 'weekly', 'wpgeo_llms_txt_regen' );
	}

	// Flush rewrite rules for llms.txt dynamic fallback.
	flush_rewrite_rules();

	// Set redirect flag for onboarding wizard.
	if ( ! get_option( 'wpgeo_onboarding_completed' ) ) {
		set_transient( 'wpgeo_activation_redirect', 1, 60 );
	}
}

/**
 * Create custom database tables via dbDelta.
 */
function wpgeo_create_tables() {
	global $wpdb;
	$charset = $wpdb->get_charset_collate();

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// Crawler log table.
	$table_log = $wpdb->prefix . 'wpgeo_crawler_log';
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$sql_log   = "CREATE TABLE {$table_log} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		crawler_name varchar(100) NOT NULL DEFAULT '',
		crawler_company varchar(100) NOT NULL DEFAULT '',
		crawler_type varchar(20) NOT NULL DEFAULT '',
		url_path varchar(2048) NOT NULL DEFAULT '',
		post_id bigint(20) unsigned NOT NULL DEFAULT 0,
		post_type varchar(50) NOT NULL DEFAULT '',
		content_type varchar(50) NOT NULL DEFAULT '',
		user_agent text NOT NULL,
		ip_hash varchar(64) NOT NULL DEFAULT '',
		timestamp datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		http_status smallint(3) unsigned NOT NULL DEFAULT 200,
		response_size bigint(20) unsigned NOT NULL DEFAULT 0,
		is_new_bot tinyint(1) NOT NULL DEFAULT 0,
		was_blocked tinyint(1) NOT NULL DEFAULT 0,
		block_rule varchar(100) NOT NULL DEFAULT '',
		robots_txt_status varchar(20) NOT NULL DEFAULT '',
		is_violation tinyint(1) NOT NULL DEFAULT 0,
		response_time_ms int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY (id),
		KEY idx_crawler_time (crawler_name, timestamp),
		KEY idx_company_time (crawler_company, timestamp),
		KEY idx_post_time (post_id, timestamp),
		KEY idx_url_time (url_path(191), timestamp),
		KEY idx_timestamp (timestamp),
		KEY idx_new_bot (is_new_bot, timestamp),
		KEY idx_blocked (was_blocked, timestamp),
		KEY idx_content_type (content_type, timestamp),
		KEY idx_crawler_type_time (crawler_type, timestamp)
	) {$charset};";

	dbDelta( $sql_log );

	// Daily aggregates table.
	$table_daily = $wpdb->prefix . 'wpgeo_crawler_daily';
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$sql_daily   = "CREATE TABLE {$table_daily} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		date date NOT NULL,
		crawler_name varchar(100) NOT NULL DEFAULT '',
		crawler_company varchar(100) NOT NULL DEFAULT '',
		crawler_type varchar(20) NOT NULL DEFAULT '',
		hit_count int(10) unsigned NOT NULL DEFAULT 0,
		unique_pages int(10) unsigned NOT NULL DEFAULT 0,
		unique_posts int(10) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY (id),
		UNIQUE KEY idx_date_crawler (date, crawler_name)
	) {$charset};";

	dbDelta( $sql_daily );

	// AI referrals table.
	$table_ref = $wpdb->prefix . 'wpgeo_ai_referrals';
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$sql_ref   = "CREATE TABLE {$table_ref} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		source varchar(50) NOT NULL DEFAULT '',
		landing_path varchar(2048) NOT NULL DEFAULT '',
		post_id bigint(20) unsigned NOT NULL DEFAULT 0,
		content_type varchar(50) NOT NULL DEFAULT '',
		geo_score tinyint(3) unsigned NOT NULL DEFAULT 0,
		timestamp datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY (id),
		KEY idx_source_time (source, timestamp),
		KEY idx_post (post_id),
		KEY idx_timestamp (timestamp)
	) {$charset};";

	dbDelta( $sql_ref );
}
register_activation_hook( __FILE__, 'wpgeo_activate' );

/**
 * Plugin deactivation.
 */
function wpgeo_deactivate() {
	wp_clear_scheduled_hook( 'wpgeo_daily_maintenance' );
	wp_clear_scheduled_hook( 'wpgeo_llms_txt_regen' );
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'wpgeo_deactivate' );

/**
 * Output branding HTML comment in page source.
 */
add_action( 'wp_head', function() {
	echo '<!-- Optimized by Arvo GEO v' . esc_html( WPGEO_VERSION ) . ' — arvogeo.com -->' . "\n";
}, 1 );

/**
 * Load plugin modules.
 */
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-settings.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-schema.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-llms-txt.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-meta-tags.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-content-analysis.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-robots.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-metabox.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-tracker.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-dashboard.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-access-control.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-woocommerce.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-admin-bar.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-ai-generator.php';
require_once WPGEO_PLUGIN_DIR . 'includes/class-wpgeo-onboarding.php';
