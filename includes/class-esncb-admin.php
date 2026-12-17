<?php
/**
 * WP Admin Dashboard & Settings UI for EliteStuff Notification & Countdown Bar.
 *
 * - Enqueues dedicated admin CSS & JS (zero inline style or script blocks).
 * - Full CSRF nonce, capability (manage_options), and strict input allowlist sanitization.
 * - Live Desktop + Mobile preview, 6 color presets, click-to-copy coupon config,
 *   display targeting, and unique-visitor analytics with secure CSV export.
 *
 * @package EliteStuff_Notification_Countdown_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESNCB_Admin {

	/**
	 * Register admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_post_esncb_save_settings', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( ESNCB_PLUGIN_FILE ),
			array( __CLASS__, 'add_action_links' )
		);
	}

	/**
	 * Add Settings link on the WordPress Plugins list table.
	 *
	 * @param array<int, string> $links Existing links.
	 * @return array<int, string>
	 */
	public static function add_action_links( $links ) {
		$settings_url = admin_url( 'admin.php?page=elitestuff-notification-bar' );
		$custom       = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings & Analytics', 'elitestuff-notification-countdown-bar' ) . '</a>',
		);
		return array_merge( $custom, $links );
	}

	/**
	 * Register top-level WP Admin menu page.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'EliteStuff Notification & Countdown Bar', 'elitestuff-notification-countdown-bar' ),
			__( 'Notification Bar', 'elitestuff-notification-countdown-bar' ),
			'manage_options',
			'elitestuff-notification-bar',
			array( __CLASS__, 'render_page' ),
			'dashicons-megaphone',
			58
		);
	}

	/**
	 * Enqueue styles and scripts strictly on our plugin's admin screen.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_elitestuff-notification-bar' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'esncb-bar-css',
			ESNCB_URL . 'assets/css/esncb-bar.css',
			array(),
			ESNCB_VERSION
		);
		wp_enqueue_style(
			'esncb-admin-css',
			ESNCB_URL . 'assets/css/esncb-admin.css',
			array( 'esncb-bar-css' ),
			ESNCB_VERSION
		);
		wp_enqueue_script(
			'esncb-admin-js',
			ESNCB_URL . 'assets/js/esncb-admin.js',
			array(),
			ESNCB_VERSION,
			true
		);

		wp_localize_script(
			'esncb-admin-js',
			'ESNCB_ADMIN',
			array(
				'presets' => esncb_get_presets(),
				'i18n'    => array(
					'showingSale'   => __( '(Previewing Sale Day + Countdown)', 'elitestuff-notification-countdown-bar' ),
					'showingNormal' => __( '(Previewing Normal Day Bar)', 'elitestuff-notification-countdown-bar' ),
					'closeLabel'    => __( 'Close announcement bar', 'elitestuff-notification-countdown-bar' ),
				),
			)
		);
	}

	/**
	 * Sanitize button rows from POST data.
	 *
	 * @param mixed $raw Raw posted rows.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sanitize_buttons( $raw ) {
		$rows  = is_array( $raw ) ? $raw : array();
		$icons = array_keys( esncb_get_icon_choices() );
		$out   = array();

		for ( $i = 0; $i < 4; $i++ ) {
			$r     = isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array();
			$icon  = isset( $r['icon'] ) ? sanitize_key( (string) $r['icon'] ) : 'none';
			$style = ( isset( $r['style'] ) && 'highlight' === $r['style'] ) ? 'highlight' : 'subtle';
			$out[] = array(
				'enabled' => ! empty( $r['enabled'] ) ? 1 : 0,
				'label'   => sanitize_text_field( (string) ( $r['label'] ?? '' ) ),
				'url'     => esncb_sanitize_safe_url( (string) ( $r['url'] ?? '' ) ),
				'icon'    => in_array( $icon, $icons, true ) ? $icon : 'none',
				'style'   => $style,
				'new_tab' => ! empty( $r['new_tab'] ) ? 1 : 0,
			);
		}
		return $out;
	}

	/**
	 * Sanitize hex color with safe fallback.
	 *
	 * @param string $val      Input color.
	 * @param string $fallback Fallback hex color.
	 * @return string
	 */
	private static function sanitize_color( $val, $fallback ) {
		$c = sanitize_hex_color( (string) $val );
		return $c ? $c : $fallback;
	}

	/**
	 * Sanitize comma-separated post/page IDs string.
	 *
	 * @param string $raw Raw comma-separated IDs.
	 * @return string
	 */
	private static function sanitize_id_list( $raw ) {
		$parts = array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) );
		$parts = array_values( array_unique( $parts ) );
		return implode( ', ', $parts );
	}

	/**
	 * Sanitize coupon code string.
	 *
	 * @param string $raw Raw coupon code.
	 * @return string
	 */
	private static function sanitize_coupon( $raw ) {
		$clean = sanitize_text_field( (string) $raw );
		$clean = preg_replace( '/[^a-zA-Z0-9_\-\.]/', '', $clean );
		return substr( (string) $clean, 0, 32 );
	}

	/**
	 * Handle settings save request.
	 */
	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'elitestuff-notification-countdown-bar' ), 403 );
		}
		check_admin_referer( 'esncb_save_nonce' );

		$defaults = esncb_get_defaults();

		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'normal';
		if ( ! in_array( $mode, array( 'normal', 'sale', 'scheduled' ), true ) ) {
			$mode = 'normal';
		}

		$position = isset( $_POST['position'] ) ? sanitize_key( wp_unslash( $_POST['position'] ) ) : 'top';
		if ( ! in_array( $position, array( 'top', 'bottom' ), true ) ) {
			$position = 'top';
		}

		$behavior = isset( $_POST['long_text_behavior'] ) ? sanitize_key( wp_unslash( $_POST['long_text_behavior'] ) ) : 'wrap';
		if ( ! in_array( $behavior, array( 'wrap', 'ticker' ), true ) ) {
			$behavior = 'wrap';
		}

		$font_size = isset( $_POST['font_size'] ) ? sanitize_key( wp_unslash( $_POST['font_size'] ) ) : 'standard';
		if ( ! in_array( $font_size, array( 'compact', 'standard', 'comfortable' ), true ) ) {
			$font_size = 'standard';
		}

		$device_vis = isset( $_POST['device_visibility'] ) ? sanitize_key( wp_unslash( $_POST['device_visibility'] ) ) : 'all';
		if ( ! in_array( $device_vis, array( 'all', 'desktop', 'mobile' ), true ) ) {
			$device_vis = 'all';
		}

		$display_scope = isset( $_POST['display_scope'] ) ? sanitize_key( wp_unslash( $_POST['display_scope'] ) ) : 'entire_site';
		if ( ! in_array( $display_scope, array( 'entire_site', 'homepage_only' ), true ) ) {
			$display_scope = 'entire_site';
		}

		$on_expire = isset( $_POST['sale_on_expire'] ) ? sanitize_key( wp_unslash( $_POST['sale_on_expire'] ) ) : 'revert';
		if ( ! in_array( $on_expire, array( 'revert', 'message', 'hide' ), true ) ) {
			$on_expire = 'revert';
		}

		$retention = isset( $_POST['retention_days'] ) ? absint( $_POST['retention_days'] ) : 180;
		if ( ! in_array( $retention, array( 0, 90, 180, 365 ), true ) ) {
			$retention = 180;
		}

		$raw_normal_btns = isset( $_POST['normal_buttons'] ) ? wp_unslash( $_POST['normal_buttons'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_sale_btns   = isset( $_POST['sale_buttons'] ) ? wp_unslash( $_POST['sale_buttons'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		$sale_start = isset( $_POST['sale_start'] ) ? sanitize_text_field( wp_unslash( $_POST['sale_start'] ) ) : '';
		$sale_end   = isset( $_POST['sale_end'] ) ? sanitize_text_field( wp_unslash( $_POST['sale_end'] ) ) : '';
		if ( '' !== $sale_start && ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $sale_start ) ) {
			$sale_start = '';
		}
		if ( '' !== $sale_end && ! preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(:\d{2})?$/', $sale_end ) ) {
			$sale_end = '';
		}

		$new = array(
			'enabled'             => ! empty( $_POST['enabled'] ) ? 1 : 0,
			'mode'                => $mode,
			'position'            => $position,
			'sticky'              => ! empty( $_POST['sticky'] ) ? 1 : 0,
			'dismissible'         => ! empty( $_POST['dismissible'] ) ? 1 : 0,
			'dismiss_hours'       => max( 1, min( 720, absint( $_POST['dismiss_hours'] ?? 12 ) ) ),
			'long_text_behavior'  => $behavior,
			'font_size'           => $font_size,

			'device_visibility'   => $device_vis,
			'display_scope'       => $display_scope,
			'exclude_page_ids'    => self::sanitize_id_list( isset( $_POST['exclude_page_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['exclude_page_ids'] ) ) : '' ),

			'analytics_enabled'   => ! empty( $_POST['analytics_enabled'] ) ? 1 : 0,
			'exclude_admins'      => ! empty( $_POST['exclude_admins'] ) ? 1 : 0,
			'retention_days'      => $retention,
			'delete_on_uninstall' => ! empty( $_POST['delete_on_uninstall'] ) ? 1 : 0,

			'normal_badge'        => sanitize_text_field( wp_unslash( $_POST['normal_badge'] ?? '' ) ),
			'normal_text'         => sanitize_text_field( wp_unslash( $_POST['normal_text'] ?? '' ) ),
			'normal_coupon'       => self::sanitize_coupon( sanitize_text_field( wp_unslash( $_POST['normal_coupon'] ?? '' ) ) ),
			'normal_bg'           => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['normal_bg'] ?? '' ) ), $defaults['normal_bg'] ),
			'normal_text_color'   => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['normal_text_color'] ?? '' ) ), $defaults['normal_text_color'] ),
			'normal_accent_bg'    => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['normal_accent_bg'] ?? '' ) ), $defaults['normal_accent_bg'] ),
			'normal_accent_txt'   => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['normal_accent_txt'] ?? '' ) ), $defaults['normal_accent_txt'] ),
			'normal_buttons'      => self::sanitize_buttons( $raw_normal_btns ),

			'sale_badge'          => sanitize_text_field( wp_unslash( $_POST['sale_badge'] ?? '' ) ),
			'sale_text'           => sanitize_text_field( wp_unslash( $_POST['sale_text'] ?? '' ) ),
			'sale_coupon'         => self::sanitize_coupon( sanitize_text_field( wp_unslash( $_POST['sale_coupon'] ?? '' ) ) ),
			'sale_bg'             => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['sale_bg'] ?? '' ) ), $defaults['sale_bg'] ),
			'sale_text_color'     => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['sale_text_color'] ?? '' ) ), $defaults['sale_text_color'] ),
			'sale_accent_bg'      => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['sale_accent_bg'] ?? '' ) ), $defaults['sale_accent_bg'] ),
			'sale_accent_txt'     => self::sanitize_color( sanitize_text_field( wp_unslash( $_POST['sale_accent_txt'] ?? '' ) ), $defaults['sale_accent_txt'] ),
			'sale_show_clock'     => ! empty( $_POST['sale_show_clock'] ) ? 1 : 0,
			'sale_clock_label'    => sanitize_text_field( wp_unslash( $_POST['sale_clock_label'] ?? '' ) ),
			'sale_start'          => $sale_start,
			'sale_end'            => $sale_end,
			'sale_on_expire'      => $on_expire,
			'sale_ended_text'     => sanitize_text_field( wp_unslash( $_POST['sale_ended_text'] ?? '' ) ),
			'sale_use_own_btns'   => ! empty( $_POST['sale_use_own_btns'] ) ? 1 : 0,
			'sale_buttons'        => self::sanitize_buttons( $raw_sale_btns ),
		);

		update_option( ESNCB_OPTION, $new );
		esncb_purge_page_caches();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'elitestuff-notification-bar',
					'updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render button rows editor table.
	 *
	 * @param string                           $prefix  Field group prefix.
	 * @param array<int, array<string, mixed>> $buttons Button rows.
	 */
	private static function render_buttons_editor( $prefix, $buttons ) {
		$icons = esncb_get_icon_choices();
		?>
		<table class="widefat striped esncb-btn-table" data-btn-group="<?php echo esc_attr( $prefix ); ?>">
			<thead>
				<tr>
					<th class="esncb-col-on"><?php esc_html_e( 'On', 'elitestuff-notification-countdown-bar' ); ?></th>
					<th class="esncb-col-label"><?php esc_html_e( 'Button Label', 'elitestuff-notification-countdown-bar' ); ?></th>
					<th><?php esc_html_e( 'Link URL', 'elitestuff-notification-countdown-bar' ); ?></th>
					<th class="esncb-col-icon"><?php esc_html_e( 'Icon', 'elitestuff-notification-countdown-bar' ); ?></th>
					<th class="esncb-col-style"><?php esc_html_e( 'Style', 'elitestuff-notification-countdown-bar' ); ?></th>
					<th class="esncb-col-tab"><?php esc_html_e( 'New Tab', 'elitestuff-notification-countdown-bar' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $buttons as $idx => $b ) : ?>
					<tr>
						<td>
							<input type="checkbox" class="esncb-live-input" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][enabled]" value="1" <?php checked( ! empty( $b['enabled'] ) ); ?>>
						</td>
						<td>
							<input type="text" class="regular-text esncb-live-input esncb-w-full" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][label]" value="<?php echo esc_attr( $b['label'] ); ?>" placeholder="<?php echo 0 === $idx ? esc_attr__( 'Shop Now', 'elitestuff-notification-countdown-bar' ) : esc_attr__( 'Button text', 'elitestuff-notification-countdown-bar' ); ?>">
						</td>
						<td>
							<input type="text" class="regular-text esncb-live-input esncb-w-full" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][url]" value="<?php echo esc_attr( $b['url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/deals/' ) ); ?>">
						</td>
						<td>
							<select class="esncb-live-input esncb-w-full" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][icon]">
								<?php foreach ( $icons as $ik => $il ) : ?>
									<option value="<?php echo esc_attr( $ik ); ?>" <?php selected( $b['icon'], $ik ); ?>><?php echo esc_html( $il ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td>
							<select class="esncb-live-input esncb-w-full" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][style]">
								<option value="highlight" <?php selected( $b['style'], 'highlight' ); ?>><?php esc_html_e( 'Highlight CTA', 'elitestuff-notification-countdown-bar' ); ?></option>
								<option value="subtle" <?php selected( $b['style'], 'subtle' ); ?>><?php esc_html_e( 'Subtle Pill', 'elitestuff-notification-countdown-bar' ); ?></option>
							</select>
						</td>
						<td class="esncb-center">
							<input type="checkbox" class="esncb-live-input" name="<?php echo esc_attr( $prefix ); ?>[<?php echo absint( $idx ); ?>][new_tab]" value="1" <?php checked( ! empty( $b['new_tab'] ) ); ?>>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render WP Admin page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$s       = esncb_get_settings();
		$presets = esncb_get_presets();
		$tz_name = wp_timezone_string();
		if ( '' === $tz_name ) {
			$tz_name = 'UTC';
		}

		$stats_range = isset( $_GET['range'] ) ? sanitize_key( wp_unslash( $_GET['range'] ) ) : '7d'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! in_array( $stats_range, array( 'today', '7d', '30d', 'all' ), true ) ) {
			$stats_range = '7d';
		}

		$stats       = ESNCB_Tracker::get_summary( $stats_range );
		$top_btn     = ! empty( $stats['buttons'] ) ? $stats['buttons'][0] : null;
		$range_items = array(
			'today' => __( 'Today', 'elitestuff-notification-countdown-bar' ),
			'7d'    => __( 'Last 7 Days', 'elitestuff-notification-countdown-bar' ),
			'30d'   => __( 'Last 30 Days', 'elitestuff-notification-countdown-bar' ),
			'all'   => __( 'All Time', 'elitestuff-notification-countdown-bar' ),
		);
		$sum_btn_hits = 0;
		foreach ( $stats['buttons'] as $sb ) {
			$sum_btn_hits += absint( $sb['hits'] );
		}
		?>
		<div class="wrap esncb-admin-wrap">
			<div class="esncb-admin-header">
				<div>
					<h1><?php esc_html_e( 'EliteStuff Notification & Countdown Bar', 'elitestuff-notification-countdown-bar' ); ?></h1>
					<p class="description"><?php esc_html_e( 'Create responsive top or bottom announcement bars with scheduled countdown timers, click-to-copy coupon codes, custom CTA buttons, targeting rules, and privacy-safe unique analytics.', 'elitestuff-notification-countdown-bar' ); ?></p>
				</div>
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View Live Site', 'elitestuff-notification-countdown-bar' ); ?> &rarr;</a>
			</div>

			<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-success is-dismissible"><p><strong><?php esc_html_e( 'Settings saved!', 'elitestuff-notification-countdown-bar' ); ?></strong> <?php esc_html_e( 'Your notification bar configuration is now live.', 'elitestuff-notification-countdown-bar' ); ?></p></div>
			<?php endif; ?>

			<?php if ( ! empty( $_GET['stats_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<div class="notice notice-info is-dismissible"><p><strong><?php esc_html_e( 'Analytics cleared!', 'elitestuff-notification-countdown-bar' ); ?></strong> <?php esc_html_e( 'Unique visitor counts are now starting fresh from zero.', 'elitestuff-notification-countdown-bar' ); ?></p></div>
			<?php endif; ?>

			<!-- Unique-Visitor Analytics Dashboard -->
			<div class="esncb-admin-card">
				<div class="esncb-stats-head">
					<div>
						<h2><?php esc_html_e( 'Unique Visitor Analytics & Clicks', 'elitestuff-notification-countdown-bar' ); ?></h2>
						<span class="esncb-subnote"><?php esc_html_e( 'Deduplicated strictly per unique visitor · Bots filtered · Zero raw IPs stored · Cache-proof', 'elitestuff-notification-countdown-bar' ); ?></span>
					</div>
					<div class="esncb-stats-actions">
						<div class="esncb-range-pills">
							<?php foreach ( $range_items as $rk => $rl ) : ?>
								<a class="<?php echo esc_attr( $stats_range === $rk ? 'esncb-range-pill is-active' : 'esncb-range-pill' ); ?>"
								   href="<?php echo esc_url( add_query_arg( array( 'page' => 'elitestuff-notification-bar', 'range' => $rk ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $rl ); ?></a>
							<?php endforeach; ?>
						</div>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esncb-inline-form">
							<input type="hidden" name="action" value="esncb_export_csv">
							<input type="hidden" name="range" value="<?php echo esc_attr( $stats_range ); ?>">
							<?php wp_nonce_field( 'esncb_export_csv_nonce' ); ?>
							<button type="submit" class="button button-small"><?php esc_html_e( 'Export CSV', 'elitestuff-notification-countdown-bar' ); ?></button>
						</form>

						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="esncb-inline-form" data-esncb-confirm="<?php esc_attr_e( 'Reset all Notification Bar unique visitor analytics to 0?', 'elitestuff-notification-countdown-bar' ); ?>">
							<input type="hidden" name="action" value="esncb_reset_stats">
							<?php wp_nonce_field( 'esncb_reset_stats_nonce' ); ?>
							<button type="submit" class="button button-small"><?php esc_html_e( 'Reset Stats', 'elitestuff-notification-countdown-bar' ); ?></button>
						</form>
					</div>
				</div>

				<div class="esncb-kpi-grid">
					<div class="esncb-kpi">
						<div class="esncb-kpi-lbl"><?php esc_html_e( 'Unique Impressions', 'elitestuff-notification-countdown-bar' ); ?></div>
						<div class="esncb-kpi-val"><?php echo esc_html( number_format_i18n( $stats['impressions'] ) ); ?></div>
						<div class="esncb-kpi-sub">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: normal impressions, 2: sale impressions */
									__( 'Normal: %1$s · Sale: %2$s', 'elitestuff-notification-countdown-bar' ),
									number_format_i18n( $stats['imp_normal'] ),
									number_format_i18n( $stats['imp_sale'] )
								)
							);
							?>
						</div>
					</div>
					<div class="esncb-kpi">
						<div class="esncb-kpi-lbl"><?php esc_html_e( 'Unique Engaged Visitors', 'elitestuff-notification-countdown-bar' ); ?></div>
						<div class="esncb-kpi-val"><?php echo esc_html( number_format_i18n( $stats['total_clicks'] ) ); ?></div>
						<div class="esncb-kpi-sub"><?php esc_html_e( 'Clicked a button or copied coupon', 'elitestuff-notification-countdown-bar' ); ?></div>
					</div>
					<div class="esncb-kpi">
						<div class="esncb-kpi-lbl"><?php esc_html_e( 'Click-Through Rate (CTR)', 'elitestuff-notification-countdown-bar' ); ?></div>
						<div class="esncb-kpi-val"><?php echo esc_html( number_format_i18n( (float) $stats['ctr'], 2 ) ); ?>%</div>
						<div class="esncb-kpi-sub"><?php esc_html_e( 'Unique clickers ÷ impressions', 'elitestuff-notification-countdown-bar' ); ?></div>
					</div>
					<div class="esncb-kpi">
						<div class="esncb-kpi-lbl"><?php esc_html_e( 'Top Action', 'elitestuff-notification-countdown-bar' ); ?></div>
						<div class="esncb-kpi-val esncb-kpi-val--sm"><?php echo $top_btn ? esc_html( $top_btn['label'] ) : '&mdash;'; ?></div>
						<div class="esncb-kpi-sub">
							<?php
							if ( $top_btn ) {
								echo esc_html(
									sprintf(
										/* translators: %s: unique visitor count */
										__( '%s unique visitors', 'elitestuff-notification-countdown-bar' ),
										number_format_i18n( $top_btn['hits'] )
									)
								);
							} else {
								esc_html_e( 'Waiting for clicks', 'elitestuff-notification-countdown-bar' );
							}
							?>
						</div>
					</div>
				</div>

				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Button / Coupon Action', 'elitestuff-notification-countdown-bar' ); ?></th>
							<th class="esncb-col-clicks"><?php esc_html_e( 'Unique Clicks', 'elitestuff-notification-countdown-bar' ); ?></th>
							<th class="esncb-col-ctr"><?php esc_html_e( 'Action CTR', 'elitestuff-notification-countdown-bar' ); ?></th>
							<th class="esncb-col-share"><?php esc_html_e( 'Click Share', 'elitestuff-notification-countdown-bar' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $stats['buttons'] ) ) : ?>
							<tr>
								<td colspan="4" class="esncb-muted-cell"><?php esc_html_e( 'No button or coupon clicks recorded in this period yet.', 'elitestuff-notification-countdown-bar' ); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ( $stats['buttons'] as $b ) :
								$btn_ctr   = $stats['impressions'] > 0 ? round( ( $b['hits'] / $stats['impressions'] ) * 100, 2 ) : 0.0;
								$btn_share = $sum_btn_hits > 0 ? round( ( $b['hits'] / $sum_btn_hits ) * 100, 1 ) : 0.0;
								?>
								<tr>
									<td><strong><?php echo esc_html( $b['label'] ); ?></strong></td>
									<td><strong><?php echo esc_html( number_format_i18n( $b['hits'] ) ); ?></strong> <?php esc_html_e( 'unique', 'elitestuff-notification-countdown-bar' ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $btn_ctr, 2 ) ); ?>%</td>
									<td>
										<div class="esncb-share-wrap">
											<div class="esncb-bar-track"><div class="esncb-bar-fill" style="width:<?php echo esc_attr( min( 100, $btn_share ) ); ?>%;"></div></div>
											<span class="esncb-share-pct"><?php echo esc_html( number_format_i18n( $btn_share, 1 ) ); ?>%</span>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<!-- Live Desktop + Mobile Preview -->
			<div class="esncb-preview-box">
				<div class="esncb-preview-head">
					<div>
						<strong><?php esc_html_e( 'Live Storefront Preview', 'elitestuff-notification-countdown-bar' ); ?></strong>
						<span id="esncb-pv-state-label" class="esncb-pv-state"></span>
					</div>
					<div class="esncb-preview-tabs">
						<button type="button" class="esncb-pv-btn is-active" data-pv-view="desktop"><?php esc_html_e( 'Desktop', 'elitestuff-notification-countdown-bar' ); ?></button>
						<button type="button" class="esncb-pv-btn" data-pv-view="mobile"><?php esc_html_e( 'Mobile (375px)', 'elitestuff-notification-countdown-bar' ); ?></button>
						<button type="button" class="esncb-pv-btn is-active" data-pv-profile="auto"><?php esc_html_e( 'Active Mode', 'elitestuff-notification-countdown-bar' ); ?></button>
						<button type="button" class="esncb-pv-btn" data-pv-profile="normal"><?php esc_html_e( 'Normal', 'elitestuff-notification-countdown-bar' ); ?></button>
						<button type="button" class="esncb-pv-btn" data-pv-profile="sale"><?php esc_html_e( 'Sale + Clock', 'elitestuff-notification-countdown-bar' ); ?></button>
					</div>
				</div>
				<div class="esncb-pv-stage" id="esncb-pv-stage">
					<div id="esncb-pv-mount"></div>
					<div class="esncb-pv-fake-hdr">
						<span><strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong></span>
						<span><?php esc_html_e( 'Home · Shop · Deals · Contact', 'elitestuff-notification-countdown-bar' ); ?></span>
					</div>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="esncb-admin-form">
				<input type="hidden" name="action" value="esncb_save_settings">
				<?php wp_nonce_field( 'esncb_save_nonce' ); ?>

				<!-- 1. Active Mode -->
				<div class="esncb-admin-card">
					<h2><?php esc_html_e( '1. Bar Status & Active Mode', 'elitestuff-notification-countdown-bar' ); ?></h2>
					<p class="esncb-toggle-row">
						<label class="esncb-main-toggle">
							<input type="checkbox" name="enabled" value="1" class="esncb-live-input" <?php checked( ! empty( $s['enabled'] ) ); ?>>
							<?php esc_html_e( 'Enable Notification Bar on Frontend', 'elitestuff-notification-countdown-bar' ); ?>
						</label>
					</p>
					<div class="esncb-mode-grid">
						<label class="esncb-mode-opt">
							<input type="radio" name="mode" value="normal" class="esncb-live-input" <?php checked( $s['mode'], 'normal' ); ?>>
							<strong><?php esc_html_e( 'Normal Day Mode', 'elitestuff-notification-countdown-bar' ); ?></strong>
							<span><?php esc_html_e( 'Shows your everyday announcement, optional coupon code, and CTA/social buttons.', 'elitestuff-notification-countdown-bar' ); ?></span>
						</label>
						<label class="esncb-mode-opt">
							<input type="radio" name="mode" value="sale" class="esncb-live-input" <?php checked( $s['mode'], 'sale' ); ?>>
							<strong><?php esc_html_e( 'Sale Day Mode (Live Now)', 'elitestuff-notification-countdown-bar' ); ?></strong>
							<span><?php esc_html_e( 'Activates your Sale Day banner with live ticking countdown clock immediately.', 'elitestuff-notification-countdown-bar' ); ?></span>
						</label>
						<label class="esncb-mode-opt">
							<input type="radio" name="mode" value="scheduled" class="esncb-live-input" <?php checked( $s['mode'], 'scheduled' ); ?>>
							<strong><?php esc_html_e( 'Scheduled Sale Mode', 'elitestuff-notification-countdown-bar' ); ?></strong>
							<span><?php esc_html_e( 'Automatically switches to Sale Mode between Start & End time, then reverts cleanly (even with page caching).', 'elitestuff-notification-countdown-bar' ); ?></span>
						</label>
					</div>
				</div>

				<!-- 2. Normal Day Settings -->
				<div class="esncb-admin-card">
					<h2><?php esc_html_e( '2. Normal Day Bar', 'elitestuff-notification-countdown-bar' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="normal_badge"><?php esc_html_e( 'Optional Short Badge', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<input type="text" id="normal_badge" name="normal_badge" class="regular-text esncb-live-input" value="<?php echo esc_attr( $s['normal_badge'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. NEW or FREE SHIPPING', 'elitestuff-notification-countdown-bar' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="normal_text"><?php esc_html_e( 'Announcement Message', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<textarea id="normal_text" name="normal_text" rows="2" class="large-text esncb-live-input" placeholder="<?php esc_attr_e( 'Write a short tagline or a longer announcement sentence...', 'elitestuff-notification-countdown-bar' ); ?>"><?php echo esc_textarea( $s['normal_text'] ); ?></textarea>
								<div class="esncb-char-count">
									<?php esc_html_e( 'Characters:', 'elitestuff-notification-countdown-bar' ); ?>
									<span data-char-for="normal_text"><?php echo absint( strlen( $s['normal_text'] ) ); ?></span>
									&mdash; <?php esc_html_e( 'Automatically balances cleanly on desktop & mobile.', 'elitestuff-notification-countdown-bar' ); ?>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="normal_coupon"><?php esc_html_e( 'Click-to-Copy Coupon Code', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<input type="text" id="normal_coupon" name="normal_coupon" class="regular-text esncb-live-input" value="<?php echo esc_attr( $s['normal_coupon'] ); ?>" placeholder="<?php esc_attr_e( 'Optional, e.g. WELCOME10', 'elitestuff-notification-countdown-bar' ); ?>" maxlength="32">
								<p class="description"><?php esc_html_e( 'Displays a dashed copyable code pill inside the bar. Copy events are tracked in your analytics table.', 'elitestuff-notification-countdown-bar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Colors & Presets', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<div class="esncb-preset-row">
									<?php foreach ( $presets as $pk => $pv ) : ?>
										<button type="button" class="esncb-preset-chip" data-preset-target="normal" data-preset-key="<?php echo esc_attr( $pk ); ?>">
											<span class="esncb-preset-swatch" style="background:<?php echo esc_attr( $pv['bg'] ); ?>;"></span>
											<?php echo esc_html( $pv['label'] ); ?>
										</button>
									<?php endforeach; ?>
								</div>
								<div class="esncb-color-grid">
									<div class="esncb-color-cell">
										<label for="normal_bg"><?php esc_html_e( 'Bar Background', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="normal_bg" name="normal_bg" class="esncb-live-input" value="<?php echo esc_attr( $s['normal_bg'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="normal_text_color"><?php esc_html_e( 'Text Color', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="normal_text_color" name="normal_text_color" class="esncb-live-input" value="<?php echo esc_attr( $s['normal_text_color'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="normal_accent_bg"><?php esc_html_e( 'Highlight Btn Bg', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="normal_accent_bg" name="normal_accent_bg" class="esncb-live-input" value="<?php echo esc_attr( $s['normal_accent_bg'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="normal_accent_txt"><?php esc_html_e( 'Highlight Btn Text', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="normal_accent_txt" name="normal_accent_txt" class="esncb-live-input" value="<?php echo esc_attr( $s['normal_accent_txt'] ); ?>">
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Action Buttons (Up to 4)', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<?php self::render_buttons_editor( 'normal_buttons', $s['normal_buttons'] ); ?>
								<p class="description esncb-mt-6"><?php esc_html_e( 'Supports full https:// URLs, relative paths (/deals/), mailto:, or tel: links.', 'elitestuff-notification-countdown-bar' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<!-- 3. Sale Day & Countdown Settings -->
				<div class="esncb-admin-card">
					<h2><?php esc_html_e( '3. Sale Day Bar & Live Countdown Clock', 'elitestuff-notification-countdown-bar' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="sale_badge"><?php esc_html_e( 'Sale Badge Tag', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<input type="text" id="sale_badge" name="sale_badge" class="regular-text esncb-live-input" value="<?php echo esc_attr( $s['sale_badge'] ); ?>" placeholder="<?php esc_attr_e( 'SALE LIVE', 'elitestuff-notification-countdown-bar' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="sale_text"><?php esc_html_e( 'Sale Day Announcement', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<textarea id="sale_text" name="sale_text" rows="2" class="large-text esncb-live-input"><?php echo esc_textarea( $s['sale_text'] ); ?></textarea>
								<div class="esncb-char-count">
									<?php esc_html_e( 'Characters:', 'elitestuff-notification-countdown-bar' ); ?>
									<span data-char-for="sale_text"><?php echo absint( strlen( $s['sale_text'] ) ); ?></span>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="sale_coupon"><?php esc_html_e( 'Sale Coupon Code', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<input type="text" id="sale_coupon" name="sale_coupon" class="regular-text esncb-live-input" value="<?php echo esc_attr( $s['sale_coupon'] ); ?>" placeholder="<?php esc_attr_e( 'Optional, e.g. FLASH40', 'elitestuff-notification-countdown-bar' ); ?>" maxlength="32">
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Countdown Clock', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<label class="esncb-block-check">
									<input type="checkbox" name="sale_show_clock" value="1" class="esncb-live-input" <?php checked( ! empty( $s['sale_show_clock'] ) ); ?>>
									<?php esc_html_e( 'Show live ticking countdown clock (DD : HH : MM : SS)', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<div class="esncb-two-col esncb-max-680 esncb-mt-8">
									<div>
										<label for="sale_start" class="esncb-field-lbl"><?php esc_html_e( 'Sale Start Date/Time (Optional — Scheduled Mode)', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="datetime-local" id="sale_start" name="sale_start" class="esncb-live-input esncb-w-full" value="<?php echo esc_attr( $s['sale_start'] ); ?>">
									</div>
									<div>
										<label for="sale_end" class="esncb-field-lbl">
											<?php
											echo esc_html(
												sprintf(
													/* translators: %s: WordPress timezone name */
													__( 'Sale End Date/Time (%s)', 'elitestuff-notification-countdown-bar' ),
													$tz_name
												)
											);
											?>
										</label>
										<input type="datetime-local" id="sale_end" name="sale_end" class="esncb-live-input esncb-w-full" value="<?php echo esc_attr( $s['sale_end'] ); ?>">
									</div>
								</div>
								<div class="esncb-two-col esncb-max-680 esncb-mt-12">
									<div>
										<label for="sale_clock_label" class="esncb-field-lbl"><?php esc_html_e( 'Clock Prefix Label', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="text" id="sale_clock_label" name="sale_clock_label" class="esncb-live-input esncb-w-full" value="<?php echo esc_attr( $s['sale_clock_label'] ); ?>" placeholder="<?php esc_attr_e( 'Ends in', 'elitestuff-notification-countdown-bar' ); ?>">
									</div>
									<div>
										<label for="sale_on_expire" class="esncb-field-lbl"><?php esc_html_e( 'When Countdown Hits 00:00:00', 'elitestuff-notification-countdown-bar' ); ?></label>
										<select id="sale_on_expire" name="sale_on_expire" class="esncb-live-input esncb-w-full">
											<option value="revert" <?php selected( $s['sale_on_expire'], 'revert' ); ?>><?php esc_html_e( 'Auto-switch back to Normal Day Bar (Recommended)', 'elitestuff-notification-countdown-bar' ); ?></option>
											<option value="message" <?php selected( $s['sale_on_expire'], 'message' ); ?>><?php esc_html_e( 'Show "Sale Ended" message', 'elitestuff-notification-countdown-bar' ); ?></option>
											<option value="hide" <?php selected( $s['sale_on_expire'], 'hide' ); ?>><?php esc_html_e( 'Hide bar completely', 'elitestuff-notification-countdown-bar' ); ?></option>
										</select>
									</div>
								</div>
								<div class="esncb-max-680 esncb-mt-10">
									<label for="sale_ended_text" class="esncb-field-lbl"><?php esc_html_e( 'Custom "Sale Ended" Message', 'elitestuff-notification-countdown-bar' ); ?></label>
									<input type="text" id="sale_ended_text" name="sale_ended_text" class="large-text esncb-live-input" value="<?php echo esc_attr( $s['sale_ended_text'] ); ?>">
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Sale Day Colors', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<div class="esncb-preset-row">
									<?php foreach ( $presets as $pk => $pv ) : ?>
										<button type="button" class="esncb-preset-chip" data-preset-target="sale" data-preset-key="<?php echo esc_attr( $pk ); ?>">
											<span class="esncb-preset-swatch" style="background:<?php echo esc_attr( $pv['bg'] ); ?>;"></span>
											<?php echo esc_html( $pv['label'] ); ?>
										</button>
									<?php endforeach; ?>
								</div>
								<div class="esncb-color-grid">
									<div class="esncb-color-cell">
										<label for="sale_bg"><?php esc_html_e( 'Sale Background', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="sale_bg" name="sale_bg" class="esncb-live-input" value="<?php echo esc_attr( $s['sale_bg'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="sale_text_color"><?php esc_html_e( 'Sale Text Color', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="sale_text_color" name="sale_text_color" class="esncb-live-input" value="<?php echo esc_attr( $s['sale_text_color'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="sale_accent_bg"><?php esc_html_e( 'Highlight Btn Bg', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="sale_accent_bg" name="sale_accent_bg" class="esncb-live-input" value="<?php echo esc_attr( $s['sale_accent_bg'] ); ?>">
									</div>
									<div class="esncb-color-cell">
										<label for="sale_accent_txt"><?php esc_html_e( 'Highlight Btn Text', 'elitestuff-notification-countdown-bar' ); ?></label>
										<input type="color" id="sale_accent_txt" name="sale_accent_txt" class="esncb-live-input" value="<?php echo esc_attr( $s['sale_accent_txt'] ); ?>">
									</div>
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Sale Day Buttons', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<label class="esncb-block-check">
									<input type="checkbox" id="sale_use_own_btns" name="sale_use_own_btns" value="1" class="esncb-live-input" <?php checked( ! empty( $s['sale_use_own_btns'] ) ); ?>>
									<?php esc_html_e( 'Use different buttons during Sale Day (leave unchecked to reuse Normal Day buttons)', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<div id="esncb-sale-btns-wrap" class="esncb-mt-10<?php echo empty( $s['sale_use_own_btns'] ) ? ' esncb-hidden' : ''; ?>">
									<?php self::render_buttons_editor( 'sale_buttons', $s['sale_buttons'] ); ?>
								</div>
							</td>
						</tr>
					</table>
				</div>

				<!-- 4. Layout, Targeting & Privacy -->
				<div class="esncb-admin-card">
					<h2><?php esc_html_e( '4. Layout, Display Targeting & Privacy', 'elitestuff-notification-countdown-bar' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="position"><?php esc_html_e( 'Bar Placement', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<select id="position" name="position" class="esncb-live-input">
									<option value="top" <?php selected( $s['position'], 'top' ); ?>><?php esc_html_e( 'Top of Page (Classic Header Announcement Bar)', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="bottom" <?php selected( $s['position'], 'bottom' ); ?>><?php esc_html_e( 'Bottom Floating Bar (Fixed to Bottom of Screen)', 'elitestuff-notification-countdown-bar' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Sticky Top Behavior', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="sticky" value="1" class="esncb-live-input" <?php checked( ! empty( $s['sticky'] ) ); ?>>
									<?php esc_html_e( 'Pin top bar to screen while scrolling (Sticky Mode)', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<p class="description"><?php esc_html_e( 'Applies when Placement is set to Top of Page. Automatically adjusts spacing for the WordPress admin bar and sticky theme headers.', 'elitestuff-notification-countdown-bar' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="long_text_behavior"><?php esc_html_e( 'Long Sentence Display', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<select id="long_text_behavior" name="long_text_behavior" class="esncb-live-input">
									<option value="wrap" <?php selected( $s['long_text_behavior'], 'wrap' ); ?>><?php esc_html_e( 'Smart Balanced Wrap (Recommended — readable multi-line, zero clipping)', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="ticker" <?php selected( $s['long_text_behavior'], 'ticker' ); ?>><?php esc_html_e( 'Smooth Horizontal Ticker (Single slim scrolling line, pauses on hover)', 'elitestuff-notification-countdown-bar' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="font_size"><?php esc_html_e( 'Text & Bar Density', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<select id="font_size" name="font_size" class="esncb-live-input">
									<option value="compact" <?php selected( $s['font_size'], 'compact' ); ?>><?php esc_html_e( 'Compact (Ultra-slim height)', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="standard" <?php selected( $s['font_size'], 'standard' ); ?>><?php esc_html_e( 'Standard (Recommended)', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="comfortable" <?php selected( $s['font_size'], 'comfortable' ); ?>><?php esc_html_e( 'Comfortable (Larger promo text)', 'elitestuff-notification-countdown-bar' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Dismiss Button', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="dismissible" value="1" class="esncb-live-input" <?php checked( ! empty( $s['dismissible'] ) ); ?>>
									<?php esc_html_e( 'Allow visitors to close the bar', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<span class="esncb-inline-gap">
									<?php esc_html_e( 'Remember dismissal for', 'elitestuff-notification-countdown-bar' ); ?>
									<input type="number" name="dismiss_hours" min="1" max="720" class="small-text" value="<?php echo absint( $s['dismiss_hours'] ); ?>">
									<?php esc_html_e( 'hours', 'elitestuff-notification-countdown-bar' ); ?>
								</span>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="device_visibility"><?php esc_html_e( 'Device Visibility', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<select id="device_visibility" name="device_visibility">
									<option value="all" <?php selected( $s['device_visibility'], 'all' ); ?>><?php esc_html_e( 'All Devices (Desktop & Mobile)', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="desktop" <?php selected( $s['device_visibility'], 'desktop' ); ?>><?php esc_html_e( 'Desktop & Tablet Only', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="mobile" <?php selected( $s['device_visibility'], 'mobile' ); ?>><?php esc_html_e( 'Mobile Only', 'elitestuff-notification-countdown-bar' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="display_scope"><?php esc_html_e( 'Page Targeting', 'elitestuff-notification-countdown-bar' ); ?></label></th>
							<td>
								<select id="display_scope" name="display_scope">
									<option value="entire_site" <?php selected( $s['display_scope'], 'entire_site' ); ?>><?php esc_html_e( 'Entire Website', 'elitestuff-notification-countdown-bar' ); ?></option>
									<option value="homepage_only" <?php selected( $s['display_scope'], 'homepage_only' ); ?>><?php esc_html_e( 'Homepage Only', 'elitestuff-notification-countdown-bar' ); ?></option>
								</select>
								<div class="esncb-mt-8">
									<label for="exclude_page_ids" class="esncb-field-lbl"><?php esc_html_e( 'Exclude Specific Page / Post IDs (comma-separated, optional)', 'elitestuff-notification-countdown-bar' ); ?></label>
									<input type="text" id="exclude_page_ids" name="exclude_page_ids" class="regular-text" value="<?php echo esc_attr( $s['exclude_page_ids'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 12, 48, 105', 'elitestuff-notification-countdown-bar' ); ?>">
								</div>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Analytics & Data Privacy', 'elitestuff-notification-countdown-bar' ); ?></th>
							<td>
								<label class="esncb-block-check">
									<input type="checkbox" name="analytics_enabled" value="1" <?php checked( ! empty( $s['analytics_enabled'] ) ); ?>>
									<?php esc_html_e( 'Enable privacy-safe unique-visitor impression & click tracking', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<label class="esncb-block-check">
									<input type="checkbox" name="exclude_admins" value="1" <?php checked( ! empty( $s['exclude_admins'] ) ); ?>>
									<?php esc_html_e( 'Exclude logged-in WordPress Administrators from analytics counts', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
								<div class="esncb-mt-8">
									<label for="retention_days" class="esncb-field-lbl"><?php esc_html_e( 'Auto-Prune Analytics Older Than', 'elitestuff-notification-countdown-bar' ); ?></label>
									<select id="retention_days" name="retention_days">
										<option value="90" <?php selected( absint( $s['retention_days'] ), 90 ); ?>><?php esc_html_e( '90 Days', 'elitestuff-notification-countdown-bar' ); ?></option>
										<option value="180" <?php selected( absint( $s['retention_days'] ), 180 ); ?>><?php esc_html_e( '180 Days (Recommended)', 'elitestuff-notification-countdown-bar' ); ?></option>
										<option value="365" <?php selected( absint( $s['retention_days'] ), 365 ); ?>><?php esc_html_e( '365 Days', 'elitestuff-notification-countdown-bar' ); ?></option>
										<option value="0" <?php selected( absint( $s['retention_days'] ), 0 ); ?>><?php esc_html_e( 'Keep Forever', 'elitestuff-notification-countdown-bar' ); ?></option>
									</select>
								</div>
								<label class="esncb-block-check esncb-mt-8">
									<input type="checkbox" name="delete_on_uninstall" value="1" <?php checked( ! empty( $s['delete_on_uninstall'] ) ); ?>>
									<?php esc_html_e( 'Delete all plugin settings and analytics data if the plugin is uninstalled', 'elitestuff-notification-countdown-bar' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<?php submit_button( __( 'Save Notification Bar Settings', 'elitestuff-notification-countdown-bar' ), 'primary large' ); ?>
			</form>

			<p class="esncb-admin-footer">
				<?php
				printf(
					/* translators: 1: plugin version, 2: link to EliteStuff plugins directory */
					esc_html__( 'EliteStuff Notification & Countdown Bar v%1$s · Built by Kartik Monga · %2$s', 'elitestuff-notification-countdown-bar' ),
					esc_html( ESNCB_VERSION ),
					'<a href="https://elitestuff.pro/wp-plugins/" target="_blank" rel="noopener noreferrer">elitestuff.pro/wp-plugins</a>'
				);
				?>
			</p>
		</div>
		<?php
	}
}
