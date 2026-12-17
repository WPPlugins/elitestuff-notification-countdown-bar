<?php
/**
 * Hardened Unique-Visitor Analytics Tracker for EliteStuff Notification & Countdown Bar.
 *
 * - Privacy-safe: stores zero raw IP addresses or personal data (salted SHA-256 hashes only).
 * - Cache-proof: uses sendBeacon / keepalive POST REST API with client + MySQL UNIQUE KEY deduplication.
 * - Security hardened: strict Origin/Referer validation, per-IP sliding-window rate limiting,
 *   server-side CTA/coupon allowlisting, prepared %i SQL queries, and CSV formula-injection neutralization.
 *
 * @package EliteStuff_Notification_Countdown_Bar
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ESNCB_Tracker {

	const DB_VERSION = '1.0';
	const DB_OPT     = 'esncb_stats_db_version';
	const EPOCH_OPT  = 'esncb_stats_reset_epoch';

	/**
	 * Register tracker hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'maybe_install_table' ), 5 );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_action( 'admin_post_esncb_reset_stats', array( __CLASS__, 'handle_reset_stats' ) );
		add_action( 'admin_post_esncb_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( ESNCB_CRON_HOOK, array( __CLASS__, 'prune_old_stats' ) );
	}

	/**
	 * Get prefixed custom analytics table name.
	 *
	 * @return string
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'esncb_unique_stats';
	}

	/**
	 * Get current stats reset epoch (invalidates browser dedupe caches on reset).
	 *
	 * @return int
	 */
	public static function get_reset_epoch() {
		return max( 1, absint( get_option( self::EPOCH_OPT, 1 ) ) );
	}

	/**
	 * Ensure table exists on activation or plugin update.
	 */
	public static function maybe_install_table() {
		if ( get_option( self::DB_OPT ) === self::DB_VERSION ) {
			return;
		}
		self::install_table();
	}

	/**
	 * Create or upgrade the unique analytics table via dbDelta.
	 */
	public static function install_table() {
		global $wpdb;
		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			first_seen DATE NOT NULL,
			event_type VARCHAR(24) NOT NULL,
			item_key VARCHAR(80) NOT NULL,
			item_label VARCHAR(140) NOT NULL DEFAULT '',
			visitor_hash CHAR(32) NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY uniq_visitor_event (event_type, item_key, visitor_hash),
			KEY idx_event_date (event_type, first_seen),
			KEY idx_visitor (visitor_hash)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
		update_option( self::DB_OPT, self::DB_VERSION );
	}

	/**
	 * Register public analytics REST route.
	 */
	public static function register_rest_routes() {
		register_rest_route(
			'esncb/v1',
			'/track',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_track_request' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Extract validated client IP from REMOTE_ADDR (never blindly trusting spoofable proxy headers).
	 *
	 * @return string
	 */
	private static function get_client_ip() {
		$raw_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$ip     = filter_var( $raw_ip, FILTER_VALIDATE_IP ) ? $raw_ip : '0.0.0.0';

		/**
		 * Filter client IP used exclusively for ephemeral rate-limiting & salted privacy-safe hashing.
		 *
		 * @param string $ip Validated REMOTE_ADDR IP.
		 */
		$filtered = apply_filters( 'esncb_client_ip', $ip );
		return filter_var( $filtered, FILTER_VALIDATE_IP ) ? $filtered : $ip;
	}

	/**
	 * Sliding-window per-IP rate limiter using transients to prevent DB flooding / DoS.
	 *
	 * @return bool True if allowed, false if rate-limited.
	 */
	private static function check_rate_limit() {
		$ip  = self::get_client_ip();
		$key = 'esncb_rl_' . substr( hash( 'sha256', $ip . wp_salt( 'nonce' ) ), 0, 20 );
		$max = absint( apply_filters( 'esncb_rate_limit_max', 30 ) );
		if ( $max < 5 ) {
			$max = 5;
		}

		$count = absint( get_transient( $key ) );
		if ( $count >= $max ) {
			return false;
		}

		set_transient( $key, $count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	/**
	 * Filter automated crawlers and bots so counts reflect real human visitors.
	 *
	 * @return bool
	 */
	private static function is_bot_request() {
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) ) : '';
		if ( '' === $ua || strlen( $ua ) < 10 ) {
			return true;
		}
		$bots = array(
			'bot',
			'crawl',
			'spider',
			'slurp',
			'mediapartners',
			'lighthouse',
			'headless',
			'pagespeed',
			'gtmetrix',
			'pingdom',
			'uptimerobot',
			'python-requests',
			'curl/',
			'wget/',
			'go-http-client',
			'ahrefs',
			'semrush',
			'mj12bot',
			'bytespider',
			'gptbot',
			'claudebot',
		);
		foreach ( $bots as $b ) {
			if ( false !== strpos( $ua, $b ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Strictly verify that Origin or Referer matches this WordPress site's host.
	 * Blocks cross-origin requests and unattributed direct API flooding.
	 *
	 * @return bool
	 */
	private static function is_same_origin() {
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! $site_host ) {
			return false;
		}
		$site_host = strtolower( $site_host );

		$has_origin = ! empty( $_SERVER['HTTP_ORIGIN'] );
		if ( $has_origin ) {
			$orig_host = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) ), PHP_URL_HOST );
			return ( ! empty( $orig_host ) && strtolower( $orig_host ) === $site_host );
		}

		$has_referer = ! empty( $_SERVER['HTTP_REFERER'] );
		if ( $has_referer ) {
			$ref_host = wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) ), PHP_URL_HOST );
			return ( ! empty( $ref_host ) && strtolower( $ref_host ) === $site_host );
		}

		return false;
	}

	/**
	 * Build an irreversible 32-char anonymous visitor hash from validated client vid or salted IP+UA fallback.
	 *
	 * @param string $raw_vid Client visitor token.
	 * @return string
	 */
	private static function build_visitor_hash( $raw_vid ) {
		$vid  = trim( (string) $raw_vid );
		$salt = wp_salt( 'nonce' );

		if ( preg_match( '/^v_[a-f0-9]{16,32}$/', $vid ) ) {
			return substr( hash( 'sha256', 'esncb_vid|' . $vid . '|' . $salt ), 0, 32 );
		}

		$ip = self::get_client_ip();
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		return substr( hash( 'sha256', 'esncb_fb|' . $ip . '|' . $ua . '|' . $salt ), 0, 32 );
	}

	/**
	 * Resolve a submitted button label against the server's configured active buttons.
	 * Prevents attackers from injecting arbitrary fake button labels into analytics.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @param string               $submitted_label Raw submitted label.
	 * @return string Canonical configured label, or empty string if not allowlisted.
	 */
	private static function match_configured_button( $settings, $submitted_label ) {
		$needle = strtolower( trim( $submitted_label ) );
		if ( '' === $needle ) {
			return '';
		}

		foreach ( array( 'normal_buttons', 'sale_buttons' ) as $group ) {
			if ( empty( $settings[ $group ] ) || ! is_array( $settings[ $group ] ) ) {
				continue;
			}
			foreach ( $settings[ $group ] as $btn ) {
				if ( empty( $btn['enabled'] ) ) {
					continue;
				}
				$cfg_label = trim( (string) ( $btn['label'] ?? '' ) );
				if ( '' !== $cfg_label && strtolower( $cfg_label ) === $needle ) {
					return $cfg_label;
				}
			}
		}

		return '';
	}

	/**
	 * Public REST tracking endpoint: POST /wp-json/esncb/v1/track
	 *
	 * @param WP_REST_Request $request Incoming request.
	 * @return WP_REST_Response
	 */
	public static function handle_track_request( WP_REST_Request $request ) {
		$s = esncb_get_settings();
		if ( empty( $s['enabled'] ) || empty( $s['analytics_enabled'] ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'skipped' => 'disabled' ), 200 );
		}

		if ( ! self::is_same_origin() ) {
			return new WP_REST_Response( array( 'ok' => false ), 403 );
		}

		if ( self::is_bot_request() ) {
			return new WP_REST_Response( array( 'ok' => true, 'skipped' => 'filtered' ), 200 );
		}

		if ( ! empty( $s['exclude_admins'] ) && is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return new WP_REST_Response( array( 'ok' => true, 'skipped' => 'admin' ), 200 );
		}

		$raw = (string) $request->get_body();
		if ( strlen( $raw ) > 2048 ) {
			return new WP_REST_Response( array( 'ok' => false ), 413 );
		}

		if ( ! self::check_rate_limit() ) {
			return new WP_REST_Response( array( 'ok' => false ), 429 );
		}

		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			$data = $request->get_params();
		}

		$event = isset( $data['event'] ) ? sanitize_key( (string) $data['event'] ) : '';
		if ( ! in_array( $event, array( 'impression', 'click', 'coupon_copy' ), true ) ) {
			return new WP_REST_Response( array( 'ok' => false ), 400 );
		}

		$mode  = ( isset( $data['mode'] ) && 'sale' === $data['mode'] ) ? 'sale' : 'normal';
		$vhash = self::build_visitor_hash( isset( $data['vid'] ) ? (string) $data['vid'] : '' );

		if ( 'impression' === $event ) {
			$item_key   = 'bar_' . $mode;
			$item_label = ( 'sale' === $mode )
				? __( 'Sale Day Bar', 'elitestuff-notification-countdown-bar' )
				: __( 'Normal Day Bar', 'elitestuff-notification-countdown-bar' );
		} elseif ( 'coupon_copy' === $event ) {
			$cfg_coupon = ( 'sale' === $mode ) ? trim( (string) $s['sale_coupon'] ) : trim( (string) $s['normal_coupon'] );
			if ( '' === $cfg_coupon ) {
				// Fallback check on the other profile for cached pages transitioning states.
				$alt_coupon = ( 'sale' === $mode ) ? trim( (string) $s['normal_coupon'] ) : trim( (string) $s['sale_coupon'] );
				$cfg_coupon = $alt_coupon;
			}
			if ( '' === $cfg_coupon ) {
				return new WP_REST_Response( array( 'ok' => false ), 400 );
			}
			$slug       = sanitize_title( $cfg_coupon );
			$item_key   = 'coupon_' . substr( str_replace( '-', '_', $slug ), 0, 64 );
			/* translators: %s: coupon code */
			$item_label = sprintf( __( 'Coupon: %s', 'elitestuff-notification-countdown-bar' ), substr( $cfg_coupon, 0, 60 ) );
			$event      = 'click';
		} else {
			$raw_label = isset( $data['label'] ) ? trim( sanitize_text_field( (string) $data['label'] ) ) : '';
			$canonical = self::match_configured_button( $s, $raw_label );
			if ( '' === $canonical ) {
				return new WP_REST_Response( array( 'ok' => false ), 400 );
			}
			$slug       = sanitize_title( $canonical );
			$item_key   = 'btn_' . substr( str_replace( '-', '_', $slug ), 0, 68 );
			$item_label = substr( $canonical, 0, 120 );
		}

		self::record_unique( $event, $item_key, $item_label, $vhash );

		$resp = new WP_REST_Response( array( 'ok' => true ), 200 );
		$resp->header( 'Cache-Control', 'no-store, no-cache, must-revalidate' );
		$resp->header( 'X-Content-Type-Options', 'nosniff' );
		return $resp;
	}

	/**
	 * Atomic unique-visitor insert (duplicates ignored via UNIQUE KEY).
	 *
	 * @param string $event_type   Event type.
	 * @param string $item_key     Item key.
	 * @param string $item_label   Display label.
	 * @param string $visitor_hash 32-char anonymous visitor hash.
	 */
	public static function record_unique( $event_type, $item_key, $item_label, $visitor_hash ) {
		global $wpdb;
		self::maybe_install_table();

		$table = self::table_name();
		$today = wp_date( 'Y-m-d' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (first_seen, event_type, item_key, item_label, visitor_hash) VALUES (%s, %s, %s, %s, %s)',
				$table,
				$today,
				$event_type,
				$item_key,
				$item_label,
				$visitor_hash
			)
		);
	}

	/**
	 * Scheduled daily retention cleanup to keep analytics table lean.
	 */
	public static function prune_old_stats() {
		$s    = esncb_get_settings();
		$days = absint( $s['retention_days'] ?? 180 );
		if ( $days <= 0 ) {
			return;
		}

		global $wpdb;
		self::maybe_install_table();
		$table  = self::table_name();
		$cutoff = wp_date( 'Y-m-d', time() - ( $days * DAY_IN_SECONDS ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE first_seen < %s',
				$table,
				$cutoff
			)
		);
	}

	/**
	 * Query unique-visitor stats for WP Admin dashboard.
	 *
	 * @param string $range 'today', '7d', '30d', or 'all'.
	 * @return array<string, mixed>
	 */
	public static function get_summary( $range = '7d' ) {
		global $wpdb;
		self::maybe_install_table();

		$table = self::table_name();
		$today = wp_date( 'Y-m-d' );

		if ( 'today' === $range ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tot_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i WHERE first_seen = %s GROUP BY event_type',
					$table,
					$today
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, item_key, MAX(item_label) AS item_label, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i WHERE first_seen = %s GROUP BY event_type, item_key ORDER BY uniq_visitors DESC',
					$table,
					$today
				),
				ARRAY_A
			);
		} elseif ( '7d' === $range || '30d' === $range ) {
			$offset = ( '7d' === $range ) ? 6 : 29;
			$since  = wp_date( 'Y-m-d', time() - ( $offset * DAY_IN_SECONDS ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tot_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i WHERE first_seen >= %s GROUP BY event_type',
					$table,
					$since
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, item_key, MAX(item_label) AS item_label, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i WHERE first_seen >= %s GROUP BY event_type, item_key ORDER BY uniq_visitors DESC',
					$table,
					$since
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tot_rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i GROUP BY event_type',
					$table
				),
				ARRAY_A
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT event_type, item_key, MAX(item_label) AS item_label, COUNT(DISTINCT visitor_hash) AS uniq_visitors FROM %i GROUP BY event_type, item_key ORDER BY uniq_visitors DESC',
					$table
				),
				ARRAY_A
			);
		}

		$unique_impressions = 0;
		$unique_clickers    = 0;
		if ( is_array( $tot_rows ) ) {
			foreach ( $tot_rows as $tr ) {
				if ( 'impression' === $tr['event_type'] ) {
					$unique_impressions = absint( $tr['uniq_visitors'] );
				} elseif ( 'click' === $tr['event_type'] ) {
					$unique_clickers = absint( $tr['uniq_visitors'] );
				}
			}
		}

		$imp_normal = 0;
		$imp_sale   = 0;
		$buttons    = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$cnt = absint( $r['uniq_visitors'] );
				if ( 'impression' === $r['event_type'] ) {
					if ( 'bar_sale' === $r['item_key'] ) {
						$imp_sale = $cnt;
					} else {
						$imp_normal = $cnt;
					}
				} elseif ( 'click' === $r['event_type'] ) {
					$buttons[] = array(
						'key'   => $r['item_key'],
						'label' => $r['item_label'] ? $r['item_label'] : $r['item_key'],
						'hits'  => $cnt,
					);
				}
			}
		}

		$ctr = $unique_impressions > 0 ? round( ( $unique_clickers / $unique_impressions ) * 100, 2 ) : 0.0;

		return array(
			'range'        => $range,
			'impressions'  => $unique_impressions,
			'imp_normal'   => $imp_normal,
			'imp_sale'     => $imp_sale,
			'total_clicks' => $unique_clickers,
			'ctr'          => $ctr,
			'buttons'      => $buttons,
		);
	}

	/**
	 * Neutralize spreadsheet formula injection characters before writing to CSV.
	 *
	 * @param string $value Raw cell string.
	 * @return string
	 */
	private static function safe_csv_cell( $value ) {
		$val = (string) $value;
		if ( '' !== $val && in_array( $val[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $val;
		}
		return $val;
	}

	/**
	 * Export analytics summary as a secure CSV download.
	 */
	public static function handle_export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'elitestuff-notification-countdown-bar' ), 403 );
		}
		check_admin_referer( 'esncb_export_csv_nonce' );

		$range = isset( $_POST['range'] ) ? sanitize_key( wp_unslash( $_POST['range'] ) ) : '30d';
		if ( ! in_array( $range, array( 'today', '7d', '30d', 'all' ), true ) ) {
			$range = '30d';
		}

		$summary  = self::get_summary( $range );
		$filename = 'elitestuff-notification-bar-stats-' . $range . '-' . wp_date( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		$out = fopen( 'php://output', 'w' );
		if ( $out ) {
			fputcsv( $out, array( 'Metric / Action', 'Unique Visitors', 'CTR (%)' ), ',', '"', '' );
			fputcsv( $out, array( 'Total Unique Impressions', $summary['impressions'], '' ), ',', '"', '' );
			fputcsv( $out, array( 'Normal Mode Impressions', $summary['imp_normal'], '' ), ',', '"', '' );
			fputcsv( $out, array( 'Sale Mode Impressions', $summary['imp_sale'], '' ), ',', '"', '' );
			fputcsv( $out, array( 'Total Unique Clickers (Any CTA)', $summary['total_clicks'], number_format( (float) $summary['ctr'], 2, '.', '' ) ), ',', '"', '' );

			foreach ( $summary['buttons'] as $b ) {
				$b_ctr = $summary['impressions'] > 0 ? round( ( $b['hits'] / $summary['impressions'] ) * 100, 2 ) : 0.0;
				fputcsv(
					$out,
					array(
						self::safe_csv_cell( $b['label'] ),
						absint( $b['hits'] ),
						number_format( $b_ctr, 2, '.', '' ),
					),
					',',
					'"',
					''
				);
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			fclose( $out );
		}
		exit;
	}

	/**
	 * Reset analytics handler (truncates table and increments reset epoch).
	 */
	public static function handle_reset_stats() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'elitestuff-notification-countdown-bar' ), 403 );
		}
		check_admin_referer( 'esncb_reset_stats_nonce' );

		global $wpdb;
		$table = self::table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) );
		update_option( self::EPOCH_OPT, self::get_reset_epoch() + 1 );

		esncb_purge_page_caches();

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'        => 'elitestuff-notification-bar',
					'stats_reset' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
