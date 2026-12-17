<?php
/**
 * Frontend Renderer for EliteStuff Notification & Countdown Bar.
 *
 * - Zero inline script blocks: passes all configuration cleanly via wp_localize_script().
 * - Full display targeting (entire site / homepage only / excluded IDs / device CSS).
 * - Supports Top (Static or Sticky) and Bottom Floating positions, Click-to-Copy Coupon Pill,
 *   Scheduled Sale Day Countdown Clock, Smart Balanced Wrap & Marquee Ticker modes.
 *
 * @package EliteStuff_Notification_Countdown_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESNCB_Renderer {

	/**
	 * Guard against duplicate rendering.
	 *
	 * @var bool
	 */
	private static $rendered = false;

	/**
	 * Hook into frontend rendering.
	 */
	public static function init() {
		if ( is_admin() ) {
			return;
		}
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ), 30 );
		add_action( 'wp_body_open', array( __CLASS__, 'render_bar' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'render_fallback' ), 5 );
	}

	/**
	 * Evaluate targeting rules to determine whether the bar should render on the current request.
	 *
	 * @return bool
	 */
	public static function should_render() {
		if ( is_admin() || is_feed() || is_embed() || wp_doing_ajax() ) {
			return false;
		}

		$s = esncb_get_settings();
		if ( empty( $s['enabled'] ) ) {
			return false;
		}

		if ( 'homepage_only' === $s['display_scope'] && ! is_front_page() && ! is_home() ) {
			return false;
		}

		$exclude_raw = trim( (string) ( $s['exclude_page_ids'] ?? '' ) );
		if ( '' !== $exclude_raw ) {
			$current_id = get_queried_object_id();
			if ( $current_id > 0 ) {
				$excluded_ids = array_filter( array_map( 'absint', explode( ',', $exclude_raw ) ) );
				if ( in_array( $current_id, $excluded_ids, true ) ) {
					return false;
				}
			}
		}

		/**
		 * Filter whether the notification bar should display on the current page.
		 *
		 * @param bool                 $should_render Current visibility decision.
		 * @param array<string, mixed> $s             Plugin settings.
		 */
		return (bool) apply_filters( 'esncb_should_render', true, $s );
	}

	/**
	 * Allowed HTML tags & attributes for safe inline SVG icon escaping via wp_kses().
	 *
	 * @return array<string, array<string, bool>>
	 */
	public static function get_allowed_svg_tags() {
		return array(
			'svg'      => array(
				'class'           => true,
				'viewbox'         => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'path'     => array( 'd' => true ),
			'line'     => array(
				'x1' => true,
				'y1' => true,
				'x2' => true,
				'y2' => true,
			),
			'rect'     => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
			),
			'circle'   => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
			'polyline' => array( 'points' => true ),
			'polygon'  => array( 'points' => true ),
		);
	}

	/**
	 * Crisp static inline SVG icons (zero external icon-font dependency).
	 *
	 * @param string $icon Icon key.
	 * @return string
	 */
	public static function get_icon_svg( $icon ) {
		switch ( sanitize_key( $icon ) ) {
			case 'deals':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>';
			case 'bolt':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';
			case 'shop':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';
			case 'gift':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>';
			case 'megaphone':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 11l18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>';
			case 'sparkles':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3z"/></svg>';
			case 'arrow':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>';
			case 'youtube':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.4.6A3 3 0 0 0 .5 6.2 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.6 9.4.6 9.4.6s7.5 0 9.4-.6a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>';
			case 'instagram':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>';
			case 'x_social':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>';
			case 'whatsapp':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>';
			case 'mail':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="4" width="20" height="16" rx="2"/><polyline points="22,6 12,13 2,6"/></svg>';
			case 'calculator':
				return '<svg class="esncb-btn-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="8" y1="10" x2="8.01" y2="10"/><line x1="12" y1="10" x2="12.01" y2="10"/><line x1="16" y1="10" x2="16.01" y2="10"/><line x1="8" y1="14" x2="8.01" y2="14"/><line x1="12" y1="14" x2="12.01" y2="14"/><line x1="16" y1="14" x2="16.01" y2="14"/></svg>';
			default:
				return '';
		}
	}

	/**
	 * Filter enabled buttons with valid labels and safe URLs.
	 *
	 * @param array<int, array<string, mixed>> $rows Raw button rows.
	 * @return array<int, array<string, mixed>>
	 */
	private static function active_buttons( $rows ) {
		$out = array();
		if ( ! is_array( $rows ) ) {
			return $out;
		}
		foreach ( $rows as $r ) {
			if ( empty( $r['enabled'] ) ) {
				continue;
			}
			$label = trim( (string) ( $r['label'] ?? '' ) );
			$url   = esncb_sanitize_safe_url( (string) ( $r['url'] ?? '' ) );
			if ( '' === $label || '' === $url ) {
				continue;
			}
			$out[] = array(
				'label'   => $label,
				'url'     => $url,
				'icon'    => sanitize_key( (string) ( $r['icon'] ?? 'none' ) ),
				'style'   => ( 'highlight' === ( $r['style'] ?? '' ) ) ? 'highlight' : 'subtle',
				'new_tab' => ! empty( $r['new_tab'] ) ? 1 : 0,
			);
		}
		return $out;
	}

	/**
	 * Resolve initial server-side state (normal / sale / ended / hidden).
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<string, mixed>
	 */
	public static function resolve_state( $s ) {
		$now      = time();
		$mode     = $s['mode'];
		$start_ts = esncb_local_to_timestamp( $s['sale_start'] );
		$end_ts   = esncb_local_to_timestamp( $s['sale_end'] );

		$state = 'normal';
		if ( 'sale' === $mode ) {
			if ( $end_ts > 0 && $now >= $end_ts ) {
				if ( 'hide' === $s['sale_on_expire'] ) {
					$state = 'hidden';
				} elseif ( 'message' === $s['sale_on_expire'] ) {
					$state = 'ended';
				} else {
					$state = 'normal';
				}
			} else {
				$state = 'sale';
			}
		} elseif ( 'scheduled' === $mode ) {
			if ( $start_ts > 0 && $now < $start_ts ) {
				$state = 'normal';
			} elseif ( $end_ts > 0 && $now >= $end_ts ) {
				if ( 'hide' === $s['sale_on_expire'] ) {
					$state = 'hidden';
				} elseif ( 'message' === $s['sale_on_expire'] ) {
					$state = 'ended';
				} else {
					$state = 'normal';
				}
			} elseif ( $start_ts > 0 || $end_ts > 0 ) {
				$state = 'sale';
			}
		}

		return array(
			'state'    => $state,
			'start_ts' => $start_ts,
			'end_ts'   => $end_ts,
		);
	}

	/**
	 * Build normalized profile payloads for both Normal and Sale states.
	 *
	 * @param array<string, mixed> $s Settings.
	 * @return array<string, array<string, mixed>>
	 */
	private static function build_profiles( $s ) {
		$normal_btns = self::active_buttons( $s['normal_buttons'] );
		$sale_btns   = ! empty( $s['sale_use_own_btns'] )
			? self::active_buttons( $s['sale_buttons'] )
			: $normal_btns;

		return array(
			'normal' => array(
				'badge'      => trim( (string) $s['normal_badge'] ),
				'text'       => trim( (string) $s['normal_text'] ),
				'coupon'     => trim( (string) $s['normal_coupon'] ),
				'bg'         => $s['normal_bg'],
				'text_color' => $s['normal_text_color'],
				'accent_bg'  => $s['normal_accent_bg'],
				'accent_txt' => $s['normal_accent_txt'],
				'buttons'    => $normal_btns,
				'show_clock' => 0,
			),
			'sale'   => array(
				'badge'       => trim( (string) $s['sale_badge'] ),
				'text'        => trim( (string) $s['sale_text'] ),
				'coupon'      => trim( (string) $s['sale_coupon'] ),
				'bg'          => $s['sale_bg'],
				'text_color'  => $s['sale_text_color'],
				'accent_bg'   => $s['sale_accent_bg'],
				'accent_txt'  => $s['sale_accent_txt'],
				'buttons'     => $sale_btns,
				'show_clock'  => ! empty( $s['sale_show_clock'] ) ? 1 : 0,
				'clock_label' => trim( (string) $s['sale_clock_label'] ),
			),
		);
	}

	/**
	 * Enqueue frontend CSS & JS + localized config cleanly (zero inline script blocks).
	 */
	public static function enqueue_assets() {
		if ( ! self::should_render() ) {
			return;
		}

		$s        = esncb_get_settings();
		$resolved = self::resolve_state( $s );
		$profiles = self::build_profiles( $s );

		wp_enqueue_style(
			'esncb-bar-css',
			ESNCB_URL . 'assets/css/esncb-bar.css',
			array(),
			ESNCB_VERSION
		);
		wp_enqueue_script(
			'esncb-bar-js',
			ESNCB_URL . 'assets/js/esncb-bar.js',
			array(),
			ESNCB_VERSION,
			true
		);

		$is_bottom = ( 'bottom' === $s['position'] );
		$is_sticky = $is_bottom || ! empty( $s['sticky'] );

		$client_cfg = array(
			'mode'         => $s['mode'],
			'position'     => $is_bottom ? 'bottom' : 'top',
			'startTs'      => intval( $resolved['start_ts'] ),
			'endTs'        => intval( $resolved['end_ts'] ),
			'onExpire'     => $s['sale_on_expire'],
			'endedText'    => trim( (string) $s['sale_ended_text'] ),
			'sticky'       => (bool) $is_sticky,
			'dismissible'  => ! empty( $s['dismissible'] ),
			'dismissHours' => max( 1, absint( $s['dismiss_hours'] ) ),
			'ticker'       => ( 'ticker' === $s['long_text_behavior'] ),
			'trackUrl'     => ! empty( $s['analytics_enabled'] ) ? esc_url_raw( rest_url( 'esncb/v1/track' ) ) : '',
			'resetEpoch'   => ESNCB_Tracker::get_reset_epoch(),
			'profiles'     => $profiles,
			'i18n'         => array(
				'copied'     => __( 'Copied!', 'elitestuff-notification-countdown-bar' ),
				'copyTitle'  => __( 'Click to copy coupon code', 'elitestuff-notification-countdown-bar' ),
				'quickLinks' => __( 'Quick links', 'elitestuff-notification-countdown-bar' ),
			),
		);

		// Use wp_add_inline_script + wp_json_encode (instead of wp_localize_script) so boolean/int flags stay typed in JS.
		wp_add_inline_script(
			'esncb-bar-js',
			'window.ESNCB_CONFIG = ' . wp_json_encode( $client_cfg, JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
			'before'
		);
	}

	/**
	 * Output server-side buttons markup cleanly.
	 *
	 * @param array<int, array<string, mixed>> $buttons Active buttons.
	 */
	private static function output_buttons( $buttons ) {
		if ( empty( $buttons ) ) {
			return;
		}
		$allowed_svg = self::get_allowed_svg_tags();
		?>
		<div class="esncb-buttons" role="group" aria-label="<?php esc_attr_e( 'Quick links', 'elitestuff-notification-countdown-bar' ); ?>">
			<?php foreach ( $buttons as $btn ) :
				$cls = 'highlight' === $btn['style'] ? 'esncb-btn esncb-btn--highlight' : 'esncb-btn esncb-btn--subtle';
				$svg = self::get_icon_svg( $btn['icon'] );
				?>
				<a class="<?php echo esc_attr( $cls ); ?>"
				   href="<?php echo esc_url( $btn['url'] ); ?>"
				   data-esncb-label="<?php echo esc_attr( $btn['label'] ); ?>"<?php echo ! empty( $btn['new_tab'] ) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
					<?php
					if ( '' !== $svg ) {
						echo wp_kses( $svg, $allowed_svg );
					}
					?>
					<span class="esncb-btn-txt"><?php echo esc_html( $btn['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Primary render hooked to wp_body_open.
	 *
	 * @param bool $is_fallback Whether invoked via wp_footer fallback.
	 */
	public static function render_bar( $is_fallback = false ) {
		if ( self::$rendered || ! self::should_render() ) {
			return;
		}
		self::$rendered = true;

		$s        = esncb_get_settings();
		$resolved = self::resolve_state( $s );
		$profiles = self::build_profiles( $s );

		$state    = $resolved['state'];
		$is_sale  = ( 'sale' === $state );
		$is_ended = ( 'ended' === $state );
		$profile  = ( $is_sale || $is_ended ) ? $profiles['sale'] : $profiles['normal'];

		$display_text = $is_ended ? trim( (string) $s['sale_ended_text'] ) : $profile['text'];
		$coupon_code  = $is_ended ? '' : trim( (string) $profile['coupon'] );
		$show_clock   = ( $is_sale && ! empty( $profile['show_clock'] ) && $resolved['end_ts'] > 0 );
		$is_ticker    = ( 'ticker' === $s['long_text_behavior'] );
		$is_bottom    = ( 'bottom' === $s['position'] );
		$is_sticky    = $is_bottom || ! empty( $s['sticky'] );
		$is_dismiss   = ! empty( $s['dismissible'] );

		$diff = max( 0, $resolved['end_ts'] - time() );
		$d    = intval( floor( $diff / DAY_IN_SECONDS ) );
		$h    = intval( floor( ( $diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ) );
		$m    = intval( floor( ( $diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ) );
		$sec  = intval( $diff % MINUTE_IN_SECONDS );

		$classes = array( 'esncb-bar' );
		if ( $is_bottom ) {
			$classes[] = 'esncb-pos-bottom';
		} elseif ( $is_sticky ) {
			$classes[] = 'esncb-is-sticky';
		}
		if ( $is_ticker ) {
			$classes[] = 'esncb-is-ticker';
		}
		if ( $is_sale ) {
			$classes[] = 'esncb-is-sale';
		}
		if ( $is_dismiss ) {
			$classes[] = 'esncb-has-close';
		}
		if ( 'hidden' === $state ) {
			$classes[] = 'esncb-is-hidden';
		}
		if ( 'desktop' === $s['device_visibility'] ) {
			$classes[] = 'esncb-only-desktop';
		} elseif ( 'mobile' === $s['device_visibility'] ) {
			$classes[] = 'esncb-only-mobile';
		}
		if ( 'compact' === $s['font_size'] ) {
			$classes[] = 'esncb-size-compact';
		} elseif ( 'comfortable' === $s['font_size'] ) {
			$classes[] = 'esncb-size-comfortable';
		}

		$style_vars = sprintf(
			'--esncb-bg:%s;--esncb-txt:%s;--esncb-accent-bg:%s;--esncb-accent-txt:%s;',
			esc_attr( $profile['bg'] ),
			esc_attr( $profile['text_color'] ),
			esc_attr( $profile['accent_bg'] ),
			esc_attr( $profile['accent_txt'] )
		);

		$badge_text = $is_ended ? '' : $profile['badge'];
		$clk_lbl    = $profiles['sale']['clock_label'];
		?>
		<aside
			id="esncb-bar"
			class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
			style="<?php echo esc_attr( $style_vars ); ?>"
			role="region"
			aria-label="<?php esc_attr_e( 'Site Announcement', 'elitestuff-notification-countdown-bar' ); ?>"
			data-esncb-state="<?php echo esc_attr( $state ); ?>"
			data-esncb-fallback="<?php echo $is_fallback ? '1' : '0'; ?>"
		>
			<div class="esncb-inner">
				<div class="esncb-msg-group">
					<span class="esncb-badge"<?php echo '' === $badge_text ? ' hidden' : ''; ?>>
						<span class="esncb-live-dot" aria-hidden="true"></span>
						<span class="esncb-badge-txt"><?php echo esc_html( $badge_text ); ?></span>
					</span>

					<?php if ( $is_ticker ) : ?>
						<div class="esncb-ticker-viewport" aria-live="polite">
							<div class="esncb-ticker-track">
								<span class="esncb-msg esncb-msg-primary"><?php echo esc_html( $display_text ); ?></span>
								<span class="esncb-ticker-sep" aria-hidden="true">&bull;</span>
								<span class="esncb-msg esncb-msg-clone" aria-hidden="true"><?php echo esc_html( $display_text ); ?></span>
								<span class="esncb-ticker-sep" aria-hidden="true">&bull;</span>
							</div>
						</div>
					<?php else : ?>
						<p class="esncb-msg esncb-msg-primary"><?php echo esc_html( $display_text ); ?></p>
					<?php endif; ?>
				</div>

				<div class="esncb-action-group">
					<button type="button"
					        class="esncb-coupon"
					        data-esncb-coupon="<?php echo esc_attr( $coupon_code ); ?>"
					        title="<?php esc_attr_e( 'Click to copy coupon code', 'elitestuff-notification-countdown-bar' ); ?>"
					        <?php echo '' === $coupon_code ? ' hidden' : ''; ?>>
						<span class="esncb-coupon-code"><?php echo esc_html( $coupon_code ); ?></span>
						<span class="esncb-coupon-ic" aria-hidden="true">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
						</span>
						<span class="esncb-coupon-status" aria-live="polite"></span>
					</button>

					<div class="esncb-clock" aria-label="<?php esc_attr_e( 'Sale countdown timer', 'elitestuff-notification-countdown-bar' ); ?>"<?php echo $show_clock ? '' : ' hidden'; ?>>
						<span class="esncb-clock-lbl"<?php echo '' === $clk_lbl ? ' hidden' : ''; ?>><?php echo esc_html( $clk_lbl ); ?></span>
						<div class="esncb-clock-units" role="timer" aria-live="off">
							<span class="esncb-unit esncb-unit-days"<?php echo $d <= 0 ? ' hidden' : ''; ?>><b class="esncb-val" data-unit="d"><?php echo esc_html( str_pad( (string) $d, 2, '0', STR_PAD_LEFT ) ); ?></b><i class="esncb-u">d</i></span>
							<span class="esncb-colon esncb-colon-days" aria-hidden="true"<?php echo $d <= 0 ? ' hidden' : ''; ?>>:</span>
							<span class="esncb-unit"><b class="esncb-val" data-unit="h"><?php echo esc_html( str_pad( (string) $h, 2, '0', STR_PAD_LEFT ) ); ?></b><i class="esncb-u">h</i></span>
							<span class="esncb-colon" aria-hidden="true">:</span>
							<span class="esncb-unit"><b class="esncb-val" data-unit="m"><?php echo esc_html( str_pad( (string) $m, 2, '0', STR_PAD_LEFT ) ); ?></b><i class="esncb-u">m</i></span>
							<span class="esncb-colon" aria-hidden="true">:</span>
							<span class="esncb-unit"><b class="esncb-val" data-unit="s"><?php echo esc_html( str_pad( (string) $sec, 2, '0', STR_PAD_LEFT ) ); ?></b><i class="esncb-u">s</i></span>
						</div>
					</div>

					<div class="esncb-buttons-slot">
						<?php self::output_buttons( $profile['buttons'] ); ?>
					</div>
				</div>
			</div>

			<?php if ( $is_dismiss ) : ?>
				<button type="button" class="esncb-close" aria-label="<?php esc_attr_e( 'Close announcement bar', 'elitestuff-notification-countdown-bar' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
				</button>
			<?php endif; ?>
		</aside>
		<?php
	}

	/**
	 * Fallback mount in wp_footer if active theme omits wp_body_open().
	 */
	public static function render_fallback() {
		if ( ! self::$rendered ) {
			self::render_bar( true );
		}
	}
}
