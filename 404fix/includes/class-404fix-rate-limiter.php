<?php
/**
 * Local, transient-based IP rate limiter for the public AJAX generation
 * endpoint. Must run BEFORE any AI work.
 *
 * Fixed windows per IP (minute / hour / day) plus a site-wide daily cap.
 * When any per-IP window limit trips, the IP is blocked for
 * 404fix_block_duration minutes. IPs are stored hashed (wp_hash) only.
 *
 * Counters are bumped BEFORE they are compared against the limit, so a
 * parallel burst can only exceed a cap by the small get/set race window
 * instead of the full concurrency factor. Note: on sites with an external
 * object cache, transients are cache-backed and may be evicted, which can
 * silently reset counters — the limiter is best-effort in that setup.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FourOhFourFix_Rate_Limiter
 */
class FourOhFourFix_Rate_Limiter {

	/**
	 * Transient key prefix.
	 */
	const PREFIX = '404fix_rl_';

	/**
	 * Check (and count) a request from the given IP.
	 *
	 * @param string $ip Client IP address (raw; it is hashed before storage).
	 * @return true|WP_Error True when allowed; WP_Error '404fix_rate_limited' with
	 *                       data { reason, retry_after } when refused.
	 */
	public static function check( string $ip ) {
		$ip_hash = wp_hash( $ip );
		$now     = time();

		$block_seconds = max( 1, (int) get_option( '404fix_block_duration', 30 ) ) * MINUTE_IN_SECONDS;

		// 1. Existing block?
		$block_key     = self::PREFIX . 'block_' . $ip_hash;
		$blocked_until = get_transient( $block_key );

		if ( false !== $blocked_until ) {
			return new WP_Error(
				'404fix_rate_limited',
				__( 'Your IP has been temporarily blocked due to too many requests.', '404fix' ),
				array(
					'reason'      => 'blocked',
					'retry_after' => max( 1, (int) $blocked_until - $now ),
				)
			);
		}

		// 2. Site-wide daily cap (0 = unlimited). Count this request FIRST,
		// then compare, so concurrent requests cannot all pass a stale read.
		$global_limit = (int) get_option( '404fix_global_daily_limit', 1000 );
		$global_key   = self::PREFIX . 'global_day';

		if ( $global_limit > 0 ) {
			$global = self::bump( $global_key, DAY_IN_SECONDS, $now );

			if ( $global['count'] > $global_limit ) {
				return new WP_Error(
					'404fix_rate_limited',
					__( 'The site-wide daily AI generation limit has been reached.', '404fix' ),
					array(
						'reason'      => 'global_daily_limit',
						'retry_after' => max( 1, $global['start'] + DAY_IN_SECONDS - $now ),
					)
				);
			}
		}

		// 3. Per-IP windows: bump first, then compare (> limit), so a parallel
		// burst can only overshoot by the get/set race window.
		$windows = array(
			'minute' => array(
				'length' => MINUTE_IN_SECONDS,
				'limit'  => (int) get_option( '404fix_rate_limit_minute', 10 ),
				'label'  => __( 'minute', '404fix' ),
			),
			'hour'   => array(
				'length' => HOUR_IN_SECONDS,
				'limit'  => (int) get_option( '404fix_rate_limit_hour', 100 ),
				'label'  => __( 'hour', '404fix' ),
			),
			'day'    => array(
				'length' => DAY_IN_SECONDS,
				'limit'  => (int) get_option( '404fix_rate_limit_day', 500 ),
				'label'  => __( 'day', '404fix' ),
			),
		);

		foreach ( $windows as $name => $window ) {
			if ( $window['limit'] <= 0 ) {
				continue; // Window disabled.
			}

			$key    = self::PREFIX . $name . '_' . $ip_hash;
			$record = self::bump( $key, $window['length'], $now );

			if ( $record['count'] > $window['limit'] ) {
				// Trip: block the IP for the configured duration.
				set_transient( $block_key, $now + $block_seconds, $block_seconds );

				return new WP_Error(
					'404fix_rate_limited',
					sprintf(
						/* translators: 1: number of requests, 2: time window name (minute/hour/day). */
						__( 'Rate limit exceeded: %1$d requests per %2$s.', '404fix' ),
						$window['limit'],
						$window['label']
					),
					array(
						'reason'      => 'rate_limit_' . $name,
						'retry_after' => $block_seconds,
					)
				);
			}
		}

		return true;
	}

	/**
	 * Read a counter window, resetting it when expired.
	 *
	 * @param string $key    Transient key.
	 * @param int    $length Window length in seconds.
	 * @param int    $now    Current timestamp.
	 * @return array array( 'count' => int, 'start' => int ).
	 */
	private static function get_window( string $key, int $length, int $now ): array {
		$record = get_transient( $key );

		if ( ! is_array( $record ) || ! isset( $record['count'], $record['start'] ) || ( $now - (int) $record['start'] ) >= $length ) {
			return array(
				'count' => 0,
				'start' => $now,
			);
		}

		return array(
			'count' => (int) $record['count'],
			'start' => (int) $record['start'],
		);
	}

	/**
	 * Increment a counter window, preserving the fixed window start.
	 *
	 * @param string $key    Transient key.
	 * @param int    $length Window length in seconds.
	 * @param int    $now    Current timestamp.
	 * @return array The updated record: array( 'count' => int, 'start' => int ).
	 */
	private static function bump( string $key, int $length, int $now ): array {
		$record = self::get_window( $key, $length, $now );

		$record['count']++;

		$ttl = max( 1, $record['start'] + $length - $now );

		set_transient( $key, $record, $ttl );

		return $record;
	}
}
