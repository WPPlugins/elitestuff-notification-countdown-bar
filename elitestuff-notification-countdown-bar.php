<?php
/**
 * Plugin Name:       EliteStuff Notification & Countdown Bar
 * Plugin URI:        https://elitestuff.pro/wp-plugins/
 * Description:       Responsive top or bottom announcement & notification bar with scheduled Sale Day countdown timer, click-to-copy coupon code, custom CTA buttons, display targeting, and privacy-safe unique-visitor analytics.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Kartik Monga
 * Author URI:        https://elitestuff.pro/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       elitestuff-notification-countdown-bar
 * Domain Path:       /languages
 *
 * @package EliteStuff_Notification_Countdown_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ESNCB_VERSION', '1.0.1' );
define( 'ESNCB_PLUGIN_FILE', __FILE__ );
define( 'ESNCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'ESNCB_URL', plugin_dir_url( __FILE__ ) );
define( 'ESNCB_OPTION', 'esncb_settings' );
define( 'ESNCB_CRON_HOOK', 'esncb_daily_stats_cleanup' );

/**
 * Curated universal commercial color presets.
 *
 * @return array<string, array<string, string>>
 */
function esncb_get_presets() {
	return array(
		'emerald_forest' => array(
			'label'      => __( 'Emerald Forest', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#1b3b2c',
			'text'       => '#ffffff',
			'accent_bg'  => '#fbbc34',
			'accent_txt' => '#14261c',
		),
		'midnight_slate' => array(
			'label'      => __( 'Midnight Slate', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#0f172a',
			'text'       => '#f8fafc',
			'accent_bg'  => '#38bdf8',
			'accent_txt' => '#082f49',
		),
		'sale_crimson'   => array(
			'label'      => __( 'Sale Crimson', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#991b1b',
			'text'       => '#ffffff',
			'accent_bg'  => '#facc15',
			'accent_txt' => '#1f0c0c',
		),
		'royal_indigo'   => array(
			'label'      => __( 'Royal Indigo', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#312e81',
			'text'       => '#ffffff',
			'accent_bg'  => '#fbbf24',
			'accent_txt' => '#1e1b4b',
		),
		'burgundy_gold'  => array(
			'label'      => __( 'Burgundy & Gold', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#7c1438',
			'text'       => '#ffffff',
			'accent_bg'  => '#fbbc34',
			'accent_txt' => '#260711',
		),
		'obsidian_clean' => array(
			'label'      => __( 'Obsidian Minimal', 'elitestuff-notification-countdown-bar' ),
			'bg'         => '#18181b',
			'text'       => '#fafafa',
			'accent_bg'  => '#ffffff',
			'accent_txt' => '#18181b',
		),
	);
}

/**
 * Available crisp SVG icon keys & labels for action buttons.
 *
 * @return array<string, string>
 */
function esncb_get_icon_choices() {
	$icons = array(
		'none'       => __( 'No Icon', 'elitestuff-notification-countdown-bar' ),
		'deals'      => __( 'Tag / Deals', 'elitestuff-notification-countdown-bar' ),
		'bolt'       => __( 'Flash / Bolt', 'elitestuff-notification-countdown-bar' ),
		'shop'       => __( 'Shopping Bag', 'elitestuff-notification-countdown-bar' ),
		'gift'       => __( 'Gift', 'elitestuff-notification-countdown-bar' ),
		'megaphone'  => __( 'Megaphone', 'elitestuff-notification-countdown-bar' ),
		'sparkles'   => __( 'Sparkles', 'elitestuff-notification-countdown-bar' ),
		'arrow'      => __( 'Arrow Right', 'elitestuff-notification-countdown-bar' ),
		'youtube'    => __( 'YouTube', 'elitestuff-notification-countdown-bar' ),
		'instagram'  => __( 'Instagram', 'elitestuff-notification-countdown-bar' ),
		'x_social'   => __( 'X / Twitter', 'elitestuff-notification-countdown-bar' ),
		'whatsapp'   => __( 'WhatsApp', 'elitestuff-notification-countdown-bar' ),
		'mail'       => __( 'Email / Newsletter', 'elitestuff-notification-countdown-bar' ),
		'calculator' => __( 'Calculator / Tool', 'elitestuff-notification-countdown-bar' ),
	);

	/**
	 * Filter available notification bar button icon choices.
	 *
	 * @param array<string, string> $icons Icon key => label map.
	 */
	return apply_filters( 'esncb_icon_choices', $icons );
}

/**
 * Strictly sanitize a button destination URL (blocks javascript:, data:, vbscript:).
 *
 * @param string $raw_url Raw URL string.
 * @return string Safe URL or empty string.
 */
function esncb_sanitize_safe_url( $raw_url ) {
	$url = trim( (string) $raw_url );
	if ( '' === $url ) {
		return '';
	}

	// Allow root-relative paths (/deals/) and anchor links (#pricing) cleanly.
	if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
		return esc_url_raw( $url );
	}
	if ( 0 === strpos( $url, '#' ) ) {
		$anchor = preg_replace( '/[^a-zA-Z0-9_\-#]/', '', $url );
		return ( strlen( $anchor ) > 1 ) ? $anchor : '';
	}

	$allowed_protocols = array( 'http', 'https', 'mailto', 'tel' );
	$sanitized         = esc_url_raw( $url, $allowed_protocols );
	if ( '' === $sanitized ) {
		return '';
	}

	$scheme = wp_parse_url( $sanitized, PHP_URL_SCHEME );
	if ( ! $scheme || ! in_array( strtolower( $scheme ), $allowed_protocols, true ) ) {
		return '';
	}

	return $sanitized;
}

/**
 * Default button rows (neutral, store-agnostic).
 *
 * @return array<int, array<string, mixed>>
 */
function esncb_default_buttons() {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
	if ( ! $shop_url ) {
		$shop_url = home_url( '/' );
	}

	return array(
		array(
			'enabled' => 1,
			'label'   => __( 'Shop Now', 'elitestuff-notification-countdown-bar' ),
			'url'     => $shop_url,
			'icon'    => 'deals',
			'style'   => 'highlight',
			'new_tab' => 0,
		),
		array(
			'enabled' => 0,
			'label'   => '',
			'url'     => '',
			'icon'    => 'none',
			'style'   => 'subtle',
			'new_tab' => 0,
		),
		array(
			'enabled' => 0,
			'label'   => '',
			'url'     => '',
			'icon'    => 'none',
			'style'   => 'subtle',
			'new_tab' => 0,
		),
		array(
			'enabled' => 0,
			'label'   => '',
			'url'     => '',
			'icon'    => 'none',
			'style'   => 'subtle',
			'new_tab' => 0,
		),
	);
}

/**
 * Default plugin settings.
 *
 * @return array<string, mixed>
 */
function esncb_get_defaults() {
	$default_end = wp_date( 'Y-m-d\TH:i', time() + DAY_IN_SECONDS );

	return array(
		'enabled'            => 1,
		'mode'               => 'normal',   // 'normal', 'sale', 'scheduled'
		'position'           => 'top',      // 'top', 'bottom'
		'sticky'             => 0,          // 0 = static top flow, 1 = sticky fixed (always fixed when bottom)
		'dismissible'        => 1,
		'dismiss_hours'      => 12,
		'long_text_behavior' => 'wrap',     // 'wrap', 'ticker'
		'font_size'          => 'standard', // 'compact', 'standard', 'comfortable'

		// Targeting & Visibility
		'device_visibility'  => 'all',      // 'all', 'desktop', 'mobile'
		'display_scope'      => 'entire_site', // 'entire_site', 'homepage_only'
		'exclude_page_ids'   => '',         // Comma-separated post/page IDs

		// Analytics & Data Retention
		'analytics_enabled'  => 1,
		'exclude_admins'     => 1,
		'retention_days'     => 180,        // 0 = forever, 90, 180, 365
		'delete_on_uninstall' => 1,

		// Normal Day Profile
		'normal_badge'       => '',
		'normal_text'        => __( 'Free shipping on orders over $50 — Explore our latest offers today.', 'elitestuff-notification-countdown-bar' ),
		'normal_coupon'      => '',
		'normal_bg'          => '#1b3b2c',
		'normal_text_color'  => '#ffffff',
		'normal_accent_bg'   => '#fbbc34',
		'normal_accent_txt'  => '#14261c',
		'normal_buttons'     => esncb_default_buttons(),

		// Sale Day Profile
		'sale_badge'         => __( 'SALE LIVE', 'elitestuff-notification-countdown-bar' ),
		'sale_text'          => __( 'Flash Sale: Save up to 40% storewide for a limited time only!', 'elitestuff-notification-countdown-bar' ),
		'sale_coupon'        => '',
		'sale_bg'            => '#991b1b',
		'sale_text_color'    => '#ffffff',
		'sale_accent_bg'     => '#facc15',
		'sale_accent_txt'    => '#1f0c0c',
		'sale_show_clock'    => 1,
		'sale_clock_label'   => __( 'Ends in', 'elitestuff-notification-countdown-bar' ),
		'sale_start'         => '',
		'sale_end'           => $default_end,
		'sale_on_expire'     => 'revert', // 'revert', 'message', 'hide'
		'sale_ended_text'    => __( 'This flash sale has ended — check back soon for new offers!', 'elitestuff-notification-countdown-bar' ),
		'sale_use_own_btns'  => 0,
		'sale_buttons'       => esncb_default_buttons(),
	);
}

/**
 * Retrieve merged and normalized plugin settings.
 *
 * @return array<string, mixed>
 */
function esncb_get_settings() {
	$defaults = esncb_get_defaults();
	$saved    = get_option( ESNCB_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$merged = wp_parse_args( $saved, $defaults );

	foreach ( array( 'normal_buttons', 'sale_buttons' ) as $bkey ) {
		$rows = isset( $merged[ $bkey ] ) && is_array( $merged[ $bkey ] ) ? array_values( $merged[ $bkey ] ) : $defaults[ $bkey ];
		$norm = array();
		for ( $i = 0; $i < 4; $i++ ) {
			$src    = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
			$norm[] = wp_parse_args(
				$src,
				array(
					'enabled' => 0,
					'label'   => '',
					'url'     => '',
					'icon'    => 'none',
					'style'   => 'subtle',
					'new_tab' => 0,
				)
			);
		}
		$merged[ $bkey ] = $norm;
	}

	/**
	 * Filter resolved notification bar settings.
	 *
	 * @param array<string, mixed> $merged Merged settings array.
	 */
	return apply_filters( 'esncb_settings', $merged );
}

/**
 * Convert a local datetime-local string (YYYY-MM-DDTHH:MM) to Unix UTC timestamp using WordPress timezone.
 *
 * @param string $dt_local Local datetime string.
 * @return int Unix timestamp or 0 if empty/invalid.
 */
function esncb_local_to_timestamp( $dt_local ) {
	$dt_local = trim( (string) $dt_local );
	if ( '' === $dt_local || ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $dt_local ) ) {
		return 0;
	}
	try {
		$tz = wp_timezone();
		$dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', substr( $dt_local, 0, 16 ), $tz );
		return $dt ? $dt->getTimestamp() : 0;
	} catch ( Exception $e ) {
		return 0;
	}
}

/**
 * Safely purge common WordPress page caches when bar settings or analytics reset change.
 */
function esncb_purge_page_caches() {
	if ( function_exists( 'WP_Optimize' ) && is_object( WP_Optimize() ) && method_exists( WP_Optimize(), 'get_page_cache' ) ) {
		$pc = WP_Optimize()->get_page_cache();
		if ( is_object( $pc ) && method_exists( $pc, 'purge' ) ) {
			$pc->purge();
		}
	}
	if ( function_exists( 'rocket_clean_domain' ) ) {
		rocket_clean_domain();
	}
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();
	}
	if ( function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
	}
	if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
		sg_cachepress_purge_cache();
	}
	if ( function_exists( 'wpfc_clear_all_cache' ) ) {
		wpfc_clear_all_cache( true );
	}
	if ( class_exists( '\LiteSpeed\Purge' ) && method_exists( '\LiteSpeed\Purge', 'purge_all' ) ) {
		\LiteSpeed\Purge::purge_all();
	}
	do_action( 'esncb_after_cache_purge' );
}

require_once ESNCB_DIR . 'includes/class-esncb-tracker.php';
require_once ESNCB_DIR . 'includes/class-esncb-renderer.php';
require_once ESNCB_DIR . 'includes/class-esncb-admin.php';

ESNCB_Tracker::init();

/**
 * Plugin activation hook: initialize defaults, DB table, and daily retention cron.
 */
function esncb_activate() {
	if ( false === get_option( ESNCB_OPTION ) ) {
		add_option( ESNCB_OPTION, esncb_get_defaults() );
	}
	ESNCB_Tracker::install_table();
	if ( ! wp_next_scheduled( ESNCB_CRON_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', ESNCB_CRON_HOOK );
	}
}
register_activation_hook( __FILE__, 'esncb_activate' );

/**
 * Plugin deactivation hook: clear scheduled cron event.
 */
function esncb_deactivate() {
	wp_clear_scheduled_hook( ESNCB_CRON_HOOK );
}
register_deactivation_hook( __FILE__, 'esncb_deactivate' );

/**
 * Bootstrap frontend renderer and admin interface.
 */
function esncb_bootstrap() {
	ESNCB_Renderer::init();
	if ( is_admin() ) {
		ESNCB_Admin::init();
	}
}
add_action( 'init', 'esncb_bootstrap' );
