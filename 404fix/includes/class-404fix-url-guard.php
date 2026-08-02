<?php
/**
 * URL abuse / uninterpretable-URL guard + AI relevance check.
 *
 * Local port of the old backend's URL protection so no AI tokens are spent on
 * junk requests. See docs/PARITY-SPEC.json ("url_guard", "relevance_check").
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FourOhFourFix_URL_Guard
 */
class FourOhFourFix_URL_Guard {

	/**
	 * Pattern-based URL check (no AI call).
	 *
	 * Abusive patterns run against the raw URL string (including query
	 * string); uninterpretable patterns run against the URL with the query
	 * string removed and one trailing slash stripped.
	 *
	 * @param string $url The 404'd URL path (as WordPress provides it, urldecoded).
	 * @return array array( 'ok' => bool, 'code' => 'ABUSIVE_URL'|'UNINTERPRETABLE_URL'|null, 'reason' => string ).
	 */
	public static function check( string $url ): array {
		// Abusive patterns — first match wins.
		$abuse_patterns = array(
			'/[<>\'"`;\\\\]/',                                  // Script-injection characters.
			'/\.(exe|dll|bat|cmd|sh|php|asp|jsp)\/?$/i',        // Executable/script extensions at end of URL (WordPress permalinks append a trailing slash).
			'#/(wp-admin|wp-login|admin|phpmyadmin|cgi-bin)#i', // Admin/probe paths.
			'#/(etc|passwd|shadow|boot|root)#i',                // System paths.
			'#\.\./|\.\.\\\\#',                                 // Path traversal ../ or ..\ .
			'/%[0-9a-f]{2}/i',                                  // Percent-encoded bytes (obfuscation).
		);

		foreach ( $abuse_patterns as $pattern ) {
			if ( preg_match( $pattern, $url ) ) {
				return array(
					'ok'     => false,
					'code'   => 'ABUSIVE_URL',
					'reason' => 'suspicious_pattern',
				);
			}
		}

		// Uninterpretable patterns — query string removed, one trailing slash stripped.
		$parts     = explode( '?', $url, 2 );
		$clean_url = preg_replace( '#/$#', '', $parts[0] );

		// Too short: 2 characters or fewer of actual path (leading slash excluded).
		if ( strlen( ltrim( $clean_url, '/' ) ) <= 2 ) {
			return array(
				'ok'     => false,
				'code'   => 'UNINTERPRETABLE_URL',
				'reason' => 'too_short',
			);
		}

		$random_patterns = array(
			'/^\/[a-f0-9]{32,}$/i',              // Single segment of 32+ hex chars (hashes).
			'/^\/[a-zA-Z0-9]{20,}$/',            // Single segment of 20+ random alphanumerics.
			'/^\/[\d]+$/',                       // Digits-only path.
			'/^\/[^a-zA-Z]+$/',                  // Path with no letters at all.
			'#^/[a-zA-Z]{1,2}/[a-f0-9]+$#i',     // 1-2 letter segment + hex segment.
		);

		foreach ( $random_patterns as $pattern ) {
			if ( preg_match( $pattern, $clean_url ) ) {
				return array(
					'ok'     => false,
					'code'   => 'UNINTERPRETABLE_URL',
					'reason' => 'random_pattern',
				);
			}
		}

		return array(
			'ok'     => true,
			'code'   => null,
			'reason' => '',
		);
	}

	/**
	 * AI URL relevance check. FAIL-OPEN: any error allows the request —
	 * this check must never be the reason a page fails to generate.
	 *
	 * Runs only when the 404fix_check_url_relevance option is on AND the site
	 * context is at least 10 characters. Rejects only when the model says
	 * relevant=false with confidence >= 80.
	 *
	 * @param string $url The 404'd URL path.
	 * @return array array( 'ok' => bool, 'code' => 'OFF_TOPIC_URL'|null, 'reason' => string [, 'confidence' => int ] ).
	 */
	public static function check_relevance( string $url ): array {
		$allow = array(
			'ok'     => true,
			'code'   => null,
			'reason' => '',
		);

		if ( ! get_option( '404fix_check_url_relevance', 1 ) ) {
			return $allow;
		}

		$site_context = trim( (string) get_option( '404fix_site_context', '' ) );

		if ( strlen( $site_context ) < 10 ) {
			return $allow;
		}

		if ( ! class_exists( 'FourOhFourFix_AI_Provider' ) ) {
			require_once __DIR__ . '/class-404fix-ai-provider.php';
		}

		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return $allow;
		}

		$system_prompt = 'You are a URL relevance checker. Given a site description and a URL path, determine if the URL could reasonably belong to this site.' . "\n\n"
			. 'Respond with JSON only:' . "\n"
			. '{' . "\n"
			. '  "relevant": true/false,' . "\n"
			. '  "confidence": 0-100,' . "\n"
			. '  "reason": "brief explanation"' . "\n"
			. '}' . "\n\n"
			. 'Be generous - if there\'s any reasonable connection, mark as relevant.' . "\n"
			. 'Only mark as NOT relevant if the URL topic is clearly unrelated to the site.';

		if ( function_exists( 'mb_substr' ) ) {
			$description = mb_substr( $site_context, 0, 500 );
		} else {
			$description = substr( $site_context, 0, 500 );
		}

		$user_prompt = 'Site description: ' . $description . "\n\n"
			. 'URL path: ' . $url . "\n\n"
			. 'Is this URL relevant to this site?';

		$result = $provider->chat(
			$system_prompt,
			$user_prompt,
			array(
				'json_mode'   => true,
				'max_tokens'  => 100,
				'temperature' => 0.1,
			)
		);

		if ( is_wp_error( $result ) ) {
			return $allow;
		}

		$parsed = FourOhFourFix_AI_Provider::extract_json( (string) $result['content'] );

		if ( ! is_array( $parsed ) ) {
			return $allow;
		}

		$relevant   = isset( $parsed['relevant'] ) ? $parsed['relevant'] : true;
		$confidence = isset( $parsed['confidence'] ) ? (int) $parsed['confidence'] : 0;

		if ( false === $relevant && $confidence >= 80 ) {
			return array(
				'ok'         => false,
				'code'       => 'OFF_TOPIC_URL',
				'reason'     => isset( $parsed['reason'] ) ? sanitize_text_field( (string) $parsed['reason'] ) : '',
				'confidence' => $confidence,
			);
		}

		return $allow;
	}
}
