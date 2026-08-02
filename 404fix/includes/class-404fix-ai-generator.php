<?php
/**
 * AI Content Generator — fully local BYOK engine.
 *
 * Single generation pipeline (no proxy/own-key split, no backend):
 * URL guard -> optional AI relevance check -> prompt builder -> provider chat
 * -> parse/validate -> plugin result shape. Also hosts improve-text,
 * brand-instructions, local site scan, key validation and local usage stats.
 *
 * The main plugin file must call FourOhFourFix_AI_Generator::init() to
 * register the admin AJAX actions.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'FourOhFourFix_Crypto' ) ) {
	require_once __DIR__ . '/class-404fix-crypto.php';
}
if ( ! class_exists( 'FourOhFourFix_URL_Guard' ) ) {
	require_once __DIR__ . '/class-404fix-url-guard.php';
}
if ( ! class_exists( 'FourOhFourFix_AI_Provider' ) ) {
	require_once __DIR__ . '/class-404fix-ai-provider.php';
}

/**
 * Class FourOhFourFix_AI_Generator
 */
class FourOhFourFix_AI_Generator {

	/**
	 * Usage stats option name.
	 */
	const USAGE_OPTION = '404fix_usage_stats';

	/**
	 * Days of usage history to keep.
	 */
	const USAGE_RETENTION_DAYS = 60;

	/**
	 * Register admin AJAX actions. Called from the main plugin file.
	 *
	 * All handlers require the manage_options capability and the
	 * '404fix_nonce' nonce (POST field 'nonce').
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'wp_ajax_404fix_test_api_key', array( __CLASS__, 'ajax_test_api_key' ) );
		add_action( 'wp_ajax_404fix_improve_text', array( __CLASS__, 'ajax_improve_text' ) );
		add_action( 'wp_ajax_404fix_site_scan', array( __CLASS__, 'ajax_site_scan' ) );
		add_action( 'wp_ajax_404fix_generate_brand_instructions', array( __CLASS__, 'ajax_generate_brand_instructions' ) );
	}

	/* ---------------------------------------------------------------------
	 * Generation pipeline
	 * ------------------------------------------------------------------ */

	/**
	 * Generate page content for a 404'd URL.
	 *
	 * @param string $url      The requested URL path.
	 * @param string $referrer The referrer URL.
	 * @return array|WP_Error Result shape: title, subtitle, meta_description,
	 *                        content (kses'd HTML), image_keywords,
	 *                        products (int[] indices), posts (int[] indices),
	 *                        ai_model, tokens_used{input,output}, generation_time.
	 */
	public static function generate( $url, $referrer = '' ) {
		$start_time = microtime( true );

		$url      = (string) $url;
		$referrer = self::sanitize_prompt_text( (string) $referrer, 500 );

		// 1. Pattern-based URL guard (no AI call).
		$guard = FourOhFourFix_URL_Guard::check( $url );

		if ( empty( $guard['ok'] ) ) {
			if ( 'ABUSIVE_URL' === $guard['code'] ) {
				return new WP_Error(
					'404fix_abusive_url',
					__( 'URL contains suspicious patterns', '404fix' ),
					array(
						'code'            => 'ABUSIVE_URL',
						'reason'          => $guard['reason'],
						'fallback_action' => 'standard_404',
					)
				);
			}

			return new WP_Error(
				'404fix_uninterpretable_url',
				__( 'URL cannot be interpreted', '404fix' ),
				array(
					'code'            => 'UNINTERPRETABLE_URL',
					'reason'          => $guard['reason'],
					'fallback_action' => 'use_configured_fallback',
				)
			);
		}

		// 2. Optional AI relevance check (fail-open inside).
		$relevance = FourOhFourFix_URL_Guard::check_relevance( $url );

		if ( empty( $relevance['ok'] ) ) {
			return new WP_Error(
				'404fix_off_topic_url',
				__( 'URL is not relevant to site content', '404fix' ),
				array(
					'code'            => 'OFF_TOPIC_URL',
					'reason'          => $relevance['reason'],
					'confidence'      => isset( $relevance['confidence'] ) ? (int) $relevance['confidence'] : 0,
					'fallback_action' => 'use_configured_fallback',
				)
			);
		}

		// 3. Provider.
		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		// 4. Prompts.
		$length        = self::get_length_settings();
		$system_prompt = self::get_system_prompt( $length );
		$user_prompt   = self::build_user_prompt( $url, $referrer );

		// 5. Chat.
		$response = $provider->chat(
			$system_prompt,
			$user_prompt,
			array(
				'json_mode'   => true,
				'temperature' => 0.7,
				'max_tokens'  => $length['max_tokens'],
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// 6. Parse and validate.
		$parsed = FourOhFourFix_AI_Provider::extract_json( (string) $response['content'] );

		if ( ! is_array( $parsed ) || empty( $parsed['title'] ) ) {
			return new WP_Error( '404fix_parse_error', __( 'Failed to parse AI response', '404fix' ) );
		}

		$image_keywords = $parsed['image_keywords'] ?? '';

		if ( is_array( $image_keywords ) ) {
			$image_keywords = implode( ', ', array_map( 'strval', $image_keywords ) );
		}

		$tokens_used = array(
			'input'  => isset( $response['input_tokens'] ) ? (int) $response['input_tokens'] : 0,
			'output' => isset( $response['output_tokens'] ) ? (int) $response['output_tokens'] : 0,
		);

		$model = isset( $response['model'] ) ? (string) $response['model'] : $provider->get_model();

		// 7. Plugin result shape (drop-in compatible).
		$result = array(
			'title'            => (string) $parsed['title'],
			'subtitle'         => (string) ( $parsed['subtitle'] ?? '' ),
			'meta_description' => (string) ( $parsed['meta_description'] ?? '' ),
			'content'          => wp_kses_post( (string) ( $parsed['content'] ?? '' ) ),
			'image_keywords'   => (string) $image_keywords,
			'products'         => self::sanitize_indices( $parsed['suggested_products'] ?? array() ),
			'posts'            => self::sanitize_indices( $parsed['suggested_posts'] ?? array() ),
			'ai_model'         => $model,
			'tokens_used'      => $tokens_used,
			'generation_time'  => microtime( true ) - $start_time,
		);

		self::track_usage( $tokens_used, $model );

		return $result;
	}

	/**
	 * Check if an error indicates the URL was rejected by the guard
	 * (abusive / uninterpretable / off-topic) and a fallback should apply.
	 *
	 * @param WP_Error $error The error to check.
	 * @return bool
	 */
	public static function is_fallback_error( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return false;
		}

		$fallback_codes = array(
			'404fix_uninterpretable_url',
			'404fix_off_topic_url',
			'404fix_abusive_url',
		);

		return in_array( $error->get_error_code(), $fallback_codes, true );
	}

	/**
	 * Get the fallback action for an error.
	 *
	 * @param WP_Error $error The error.
	 * @return string The fallback action to take.
	 */
	public static function get_fallback_action( $error ) {
		if ( ! is_wp_error( $error ) ) {
			return 'standard_404';
		}

		$data = $error->get_error_data();

		return isset( $data['fallback_action'] ) ? $data['fallback_action'] : 'standard_404';
	}

	/* ---------------------------------------------------------------------
	 * Improve text / brand instructions / site scan
	 * ------------------------------------------------------------------ */

	/**
	 * Rewrite rough site notes into a rich site description (same language
	 * as the input).
	 *
	 * @param string $text Rough notes.
	 * @return array|WP_Error array( 'improved_text' => string, 'tokens_used' => int ).
	 */
	public static function improve_text( string $text ) {
		$text = self::sanitize_prompt_text( $text, 2000 );

		if ( '' === $text ) {
			return new WP_Error( '404fix_invalid_input', __( 'No text provided to improve.', '404fix' ) );
		}

		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$system_prompt = <<<'PROMPT'
You are an expert at writing comprehensive website descriptions for AI systems.

Your task is to transform the user's rough notes about their website into a RICH, DETAILED site description that will help AI generate better content.

## OUTPUT FORMAT
Write a flowing, comprehensive paragraph (150-250 words) that covers:

1. **Identity**: "[Site name] is a [type of business/site]..."
2. **Core offering**: What products/services/content the site provides
3. **Target audience**: Who the site serves (demographics, interests, needs)
4. **Unique value**: What makes this site special or different
5. **Tone & brand voice**: The personality of the site (professional, friendly, luxurious, etc.)
6. **Key topics/categories**: Main areas of focus
7. **Goals**: What the site aims to achieve for visitors

## EXAMPLE OUTPUT
"'Queen's Jewels' is a luxury online store selling original designer gold and diamond jewelry. The site serves women aged 25-55 looking for quality pieces for special occasions such as weddings, birthdays and gifts. The brand blends tradition with modern design, with an emphasis on handcrafted artistry and authentic gemstones. The tone is elegant and inviting, with warm, personal service. Main categories include engagement rings, gold necklaces, diamond earrings and bracelets. The site aims to deliver a premium shopping experience with fast shipping, gift wrapping and personalized jewelry customization."

## RULES
- Write in the SAME LANGUAGE as the input
- Be specific and detailed, not generic
- Include concrete examples where possible
- Make it useful for AI content generation
- Output ONLY the improved description, no explanations
PROMPT;

		$user_prompt = "Transform these rough notes about a website into a comprehensive site description:\n\n" . $text;

		$response = $provider->chat(
			$system_prompt,
			$user_prompt,
			array(
				'json_mode'   => false,
				'temperature' => 0.7,
				'max_tokens'  => 1000,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$tokens = array(
			'input'  => (int) ( $response['input_tokens'] ?? 0 ),
			'output' => (int) ( $response['output_tokens'] ?? 0 ),
		);

		self::track_usage( $tokens, (string) ( $response['model'] ?? $provider->get_model() ) );

		return array(
			'improved_text' => trim( (string) $response['content'] ),
			'tokens_used'   => $tokens['input'] + $tokens['output'],
		);
	}

	/**
	 * Generate brand/custom instructions from a user prompt.
	 *
	 * The prompt is sent AS-IS as the single user message (no system prompt).
	 *
	 * @param string $prompt User-supplied prompt.
	 * @return array|WP_Error array( 'instructions' => string, 'tokens_used' => int ).
	 */
	public static function generate_brand_instructions( string $prompt ) {
		$prompt = self::sanitize_prompt_text( $prompt, 2000 );

		if ( '' === $prompt ) {
			return new WP_Error( '404fix_invalid_input', __( 'No prompt provided.', '404fix' ) );
		}

		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$response = $provider->chat(
			'',
			$prompt,
			array(
				'json_mode'   => false,
				'temperature' => 0.7,
				'max_tokens'  => 300,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$tokens = array(
			'input'  => (int) ( $response['input_tokens'] ?? 0 ),
			'output' => (int) ( $response['output_tokens'] ?? 0 ),
		);

		self::track_usage( $tokens, (string) ( $response['model'] ?? $provider->get_model() ) );

		return array(
			'instructions' => trim( (string) $response['content'] ),
			'tokens_used'  => $tokens['input'] + $tokens['output'],
		);
	}

	/**
	 * Fully local AI site scan: collect site signals and ask the provider to
	 * write a comprehensive site-context paragraph, detect the site language
	 * and suggest a tone.
	 *
	 * @return array|WP_Error array( 'site_context' => string, 'detected_language' => string,
	 *                        'suggested_tone' => string, 'tokens_used' => int ).
	 */
	public static function site_scan() {
		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$signals = self::collect_site_signals();

		$system_prompt = 'You are an expert website analyst. You will receive raw signals collected from a WordPress site '
			. "(name, tagline, page titles, recent post titles, product categories).\n\n"
			. "Write a comprehensive site-context description that an AI content generator can use to produce on-brand content for this site.\n\n"
			. "## TASK\n"
			. "1. Write a flowing, comprehensive paragraph (150-250 words) covering: identity, core offering, target audience, unique value, tone & brand voice, key topics/categories, and goals.\n"
			. "2. Detect the site's primary language from the signals.\n"
			. "3. Suggest the most fitting content tone.\n\n"
			. "## RULES\n"
			. "- Write the site description in the site's own primary language\n"
			. "- Be specific and detailed, not generic\n"
			. "- Base everything ONLY on the provided signals; do not invent facts\n\n"
			. "## OUTPUT FORMAT\n"
			. "Respond with JSON only:\n"
			. "{\n"
			. "  \"site_context\": \"the 150-250 word description\",\n"
			. "  \"detected_language\": \"two-letter language code, e.g. en, he, es, fr, de, ar\",\n"
			. "  \"suggested_tone\": \"one of: friendly, professional, casual, humorous, formal, playful, empathetic\"\n"
			. '}';

		$response = $provider->chat(
			$system_prompt,
			$signals,
			array(
				'json_mode'   => true,
				'temperature' => 0.7,
				'max_tokens'  => 1000,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$parsed = FourOhFourFix_AI_Provider::extract_json( (string) $response['content'] );

		if ( ! is_array( $parsed ) || empty( $parsed['site_context'] ) ) {
			return new WP_Error( '404fix_parse_error', __( 'Failed to parse AI response', '404fix' ) );
		}

		$tokens = array(
			'input'  => (int) ( $response['input_tokens'] ?? 0 ),
			'output' => (int) ( $response['output_tokens'] ?? 0 ),
		);

		self::track_usage( $tokens, (string) ( $response['model'] ?? $provider->get_model() ) );

		return array(
			'site_context'      => trim( (string) $parsed['site_context'] ),
			'detected_language' => sanitize_text_field( (string) ( $parsed['detected_language'] ?? '' ) ),
			'suggested_tone'    => sanitize_text_field( (string) ( $parsed['suggested_tone'] ?? '' ) ),
			'tokens_used'       => $tokens['input'] + $tokens['output'],
		);
	}

	/* ---------------------------------------------------------------------
	 * API key handling
	 * ------------------------------------------------------------------ */

	/**
	 * Validate the stored API key against the configured provider.
	 *
	 * @return array array( 'valid' => bool, 'error' => string|null ).
	 */
	public static function validate_api_key(): array {
		$provider = FourOhFourFix_AI_Provider::get_instance();

		if ( is_wp_error( $provider ) ) {
			return array(
				'valid' => false,
				'error' => $provider->get_error_message(),
			);
		}

		return $provider->validate_key();
	}

	/**
	 * Encrypt an API key for storage (kept public API; writes v2 format).
	 *
	 * @param string $key Plaintext API key.
	 * @return string Encrypted key ('' for empty input).
	 */
	public static function encrypt_api_key( $key ) {
		$key = (string) $key;

		if ( '' === $key ) {
			return '';
		}

		return FourOhFourFix_Crypto::encrypt( $key );
	}

	/**
	 * Whether a usable (decryptable, non-empty) API key is configured.
	 *
	 * @return bool
	 */
	public static function is_configured(): bool {
		$encrypted = (string) get_option( '404fix_api_key', '' );

		if ( '' === $encrypted ) {
			return false;
		}

		return '' !== FourOhFourFix_Crypto::decrypt( $encrypted );
	}

	/* ---------------------------------------------------------------------
	 * Local usage stats
	 * ------------------------------------------------------------------ */

	/**
	 * Record a successful AI call in local usage stats (option
	 * 404fix_usage_stats). Rolling per-day totals for the last 60 days.
	 * No remote reporting of any kind.
	 *
	 * @param array  $tokens_used array( 'input' => int, 'output' => int ).
	 * @param string $model       Model id used.
	 * @return void
	 */
	public static function track_usage( array $tokens_used, string $model ): void {
		$stats = get_option( self::USAGE_OPTION, array() );

		if ( ! is_array( $stats ) ) {
			$stats = array();
		}

		$today = current_time( 'Y-m-d' );

		if ( ! isset( $stats[ $today ] ) || ! is_array( $stats[ $today ] ) ) {
			$stats[ $today ] = array(
				'requests'      => 0,
				'input_tokens'  => 0,
				'output_tokens' => 0,
				'models'        => array(),
			);
		}

		$stats[ $today ]['requests']      = (int) ( $stats[ $today ]['requests'] ?? 0 ) + 1;
		$stats[ $today ]['input_tokens']  = (int) ( $stats[ $today ]['input_tokens'] ?? 0 ) + max( 0, (int) ( $tokens_used['input'] ?? 0 ) );
		$stats[ $today ]['output_tokens'] = (int) ( $stats[ $today ]['output_tokens'] ?? 0 ) + max( 0, (int) ( $tokens_used['output'] ?? 0 ) );

		if ( '' !== $model ) {
			if ( ! isset( $stats[ $today ]['models'] ) || ! is_array( $stats[ $today ]['models'] ) ) {
				$stats[ $today ]['models'] = array();
			}
			$stats[ $today ]['models'][ $model ] = (int) ( $stats[ $today ]['models'][ $model ] ?? 0 ) + 1;
		}

		// Prune entries older than the retention window.
		$cutoff = strtotime( $today ) - ( self::USAGE_RETENTION_DAYS * DAY_IN_SECONDS );

		foreach ( array_keys( $stats ) as $day ) {
			$day_ts = strtotime( (string) $day );

			if ( false === $day_ts || $day_ts < $cutoff ) {
				unset( $stats[ $day ] );
			}
		}

		ksort( $stats );

		update_option( self::USAGE_OPTION, $stats, false );
	}

	/**
	 * Get local usage stats.
	 *
	 * @return array array( 'days' => array( 'Y-m-d' => array( requests, input_tokens, output_tokens, models ) ),
	 *                      'totals' => array( 'requests' => int, 'input_tokens' => int, 'output_tokens' => int ) ).
	 */
	public static function get_usage_stats(): array {
		$stats = get_option( self::USAGE_OPTION, array() );

		if ( ! is_array( $stats ) ) {
			$stats = array();
		}

		ksort( $stats );

		$totals = array(
			'requests'      => 0,
			'input_tokens'  => 0,
			'output_tokens' => 0,
		);

		foreach ( $stats as $day_stats ) {
			if ( ! is_array( $day_stats ) ) {
				continue;
			}

			$totals['requests']      += (int) ( $day_stats['requests'] ?? 0 );
			$totals['input_tokens']  += (int) ( $day_stats['input_tokens'] ?? 0 );
			$totals['output_tokens'] += (int) ( $day_stats['output_tokens'] ?? 0 );
		}

		return array(
			'days'   => $stats,
			'totals' => $totals,
		);
	}

	/* ---------------------------------------------------------------------
	 * Admin AJAX handlers (manage_options + nonce '404fix_nonce')
	 * ------------------------------------------------------------------ */

	/**
	 * AJAX: test an API key (posted key + provider, or the stored ones).
	 *
	 * POST: nonce, [api_key], [provider], [model], [base_url].
	 *
	 * @return void
	 */
	public static function ajax_test_api_key(): void {
		self::verify_admin_request();

		$posted_key  = isset( $_POST['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) ) : '';
		$provider_id = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : (string) get_option( '404fix_ai_provider', 'openai' );
		$model       = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : (string) get_option( '404fix_ai_model', '' );
		$base_url    = isset( $_POST['base_url'] ) ? FourOhFourFix_AI_Provider::sanitize_base_url( wp_unslash( $_POST['base_url'] ) ) : (string) get_option( '404fix_ai_base_url', '' );

		// A masked value (e.g. "sk-…abcd") means "use the stored key".
		$is_mask = ( false !== strpos( $posted_key, '…' ) || false !== strpos( $posted_key, '*' ) );

		if ( '' === $posted_key || $is_mask ) {
			$encrypted  = (string) get_option( '404fix_api_key', '' );
			$posted_key = ( '' !== $encrypted ) ? FourOhFourFix_Crypto::decrypt( $encrypted ) : '';
		}

		if ( '' === $posted_key ) {
			wp_send_json_error(
				array(
					'valid'   => false,
					'message' => __( 'No API key provided.', '404fix' ),
				)
			);
		}

		$provider = FourOhFourFix_AI_Provider::create(
			$provider_id,
			$posted_key,
			$model,
			( 'custom' === $provider_id ) ? $base_url : ''
		);

		$result = $provider->validate_key();

		if ( ! empty( $result['valid'] ) ) {
			wp_send_json_success(
				array(
					'valid'   => true,
					'message' => __( 'API key is valid.', '404fix' ),
				)
			);
		}

		wp_send_json_error(
			array(
				'valid'   => false,
				'message' => ! empty( $result['error'] ) ? $result['error'] : __( 'API key validation failed.', '404fix' ),
			)
		);
	}

	/**
	 * AJAX: improve a rough site description with AI.
	 *
	 * POST: nonce, text.
	 *
	 * @return void
	 */
	public static function ajax_improve_text(): void {
		self::verify_admin_request();

		$text = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';

		$result = self::improve_text( $text );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX: run the local AI site scan.
	 *
	 * POST: nonce.
	 *
	 * @return void
	 */
	public static function ajax_site_scan(): void {
		self::verify_admin_request();

		$result = self::site_scan();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * AJAX: generate brand instructions from a prompt.
	 *
	 * POST: nonce, prompt.
	 *
	 * @return void
	 */
	public static function ajax_generate_brand_instructions(): void {
		self::verify_admin_request();

		$prompt = isset( $_POST['prompt'] ) ? sanitize_textarea_field( wp_unslash( $_POST['prompt'] ) ) : '';

		$result = self::generate_brand_instructions( $prompt );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Shared admin AJAX guard: nonce '404fix_nonce' (field 'nonce') +
	 * manage_options capability.
	 *
	 * @return void
	 */
	private static function verify_admin_request(): void {
		check_ajax_referer( '404fix_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to do this.', '404fix' ) ),
				403
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * Prompt building
	 * ------------------------------------------------------------------ */

	/**
	 * Content-length settings for the configured 404fix_content_length.
	 *
	 * @return array array( 'words', 'paragraphs', 'description', 'max_tokens' ).
	 */
	private static function get_length_settings(): array {
		$length_map = array(
			'short'  => array(
				'words'       => '100-150',
				'paragraphs'  => '1-2',
				'description' => 'Keep it brief and to the point. Only essential information.',
				'max_tokens'  => 800,
			),
			'medium' => array(
				'words'       => '250-350',
				'paragraphs'  => '3-4',
				'description' => 'Balanced content with helpful details.',
				'max_tokens'  => 1500,
			),
			'long'   => array(
				'words'       => '500-700',
				'paragraphs'  => '5-7',
				'description' => 'Comprehensive, detailed content with multiple sections and in-depth information.',
				'max_tokens'  => 2500,
			),
		);

		$content_length = (string) get_option( '404fix_content_length', 'medium' );

		return $length_map[ $content_length ] ?? $length_map['medium'];
	}

	/**
	 * Full language name for the prompt.
	 *
	 * @return string
	 */
	private static function get_language_name(): string {
		$language_map = array(
			'en' => 'English',
			'he' => 'Hebrew',
			'es' => 'Spanish',
			'fr' => 'French',
			'de' => 'German',
			'ar' => 'Arabic',
			'ru' => 'Russian',
		);

		$language = (string) get_option( '404fix_site_language', 'en' );

		return $language_map[ $language ] ?? 'English';
	}

	/**
	 * Tone description for the prompt.
	 *
	 * @return string
	 */
	private static function get_tone_description(): string {
		$tone_map = array(
			'friendly'     => 'warm, helpful, and approachable. Use conversational language that makes visitors feel welcome.',
			'professional' => 'business-like, authoritative, and trustworthy. Use formal language that builds credibility.',
			'casual'       => 'relaxed, fun, and conversational. Feel free to use informal language, humor, and even emojis where appropriate.',
			'humorous'     => 'witty and light-hearted. Use clever wordplay and gentle humor while staying genuinely helpful.',
			'formal'       => 'polished, precise, and courteous. Use refined language appropriate for a professional audience.',
			'playful'      => 'energetic and fun. Use lively language, playful phrasing, and an upbeat attitude.',
			'empathetic'   => 'understanding and caring. Acknowledge the visitor\'s needs and be genuinely helpful.',
		);

		$tone = (string) get_option( '404fix_ai_tone', 'friendly' );

		return $tone_map[ $tone ] ?? $tone_map['friendly'];
	}

	/**
	 * Optional personality lines (writing style / emoji usage / CTA style)
	 * for the LANGUAGE & TONE section. Only options that are actually set
	 * produce a line.
	 *
	 * @return string Lines starting with "\n- ..." or ''.
	 */
	private static function get_personality_lines(): string {
		$lines = '';

		$style_instructions = array(
			'concise'      => 'Keep sentences short and direct. No filler.',
			'balanced'     => 'Use clear, moderately detailed writing with helpful information.',
			'detailed'     => 'Provide comprehensive coverage with helpful context and multiple suggestions.',
			'storytelling' => 'Use an engaging narrative style that guides the visitor.',
		);

		$style = (string) get_option( '404fix_ai_writing_style', '' );

		if ( isset( $style_instructions[ $style ] ) ) {
			$lines .= "\n- Style: " . $style_instructions[ $style ];
		}

		$emoji_instructions = array(
			'none'       => 'Do not use any emojis in the content.',
			'minimal'    => 'Use emojis sparingly - only 1-2 in the entire content if appropriate.',
			'moderate'   => 'Include emojis where they add value - about 3-5 throughout the content.',
			'expressive' => 'Use emojis liberally to make the content more engaging and visual.',
		);

		$emoji = (string) get_option( '404fix_ai_emoji_usage', '' );

		if ( isset( $emoji_instructions[ $emoji ] ) ) {
			$lines .= "\n- Emojis: " . $emoji_instructions[ $emoji ];
		}

		$cta_instructions = array(
			'helpful'    => 'Focus on helping the visitor find what they need. Suggest alternatives and guide them.',
			'sales'      => 'Emphasize products and services. Include promotional language and encourage purchases.',
			'engagement' => 'Encourage exploration of the site. Make the visitor curious about other content.',
			'support'    => 'Offer help options prominently. Mention contact methods and support availability.',
		);

		$cta = (string) get_option( '404fix_ai_cta_style', '' );

		if ( isset( $cta_instructions[ $cta ] ) ) {
			$lines .= "\n- Call-to-action: " . $cta_instructions[ $cta ];
		}

		return $lines;
	}

	/**
	 * Build the system prompt (backend template structure + plugin extras:
	 * site name, personality lines where configured, internal-links guideline).
	 *
	 * @param array $length Length settings from get_length_settings().
	 * @return string
	 */
	private static function get_system_prompt( array $length ): string {
		$display_mode = (string) get_option( '404fix_display_mode', 'error_page' );
		$is_stealth   = ( 'stealth' === $display_mode );

		$lang_name         = self::get_language_name();
		$tone_description  = self::get_tone_description();
		$personality_lines = self::get_personality_lines();
		$site_name         = get_bloginfo( 'name' );
		$site_context      = self::sanitize_prompt_text( (string) get_option( '404fix_site_context', '' ), 2000 );
		$custom            = self::sanitize_prompt_text( (string) get_option( '404fix_ai_custom_instructions', '' ), 2000 );
		$integrate         = (bool) get_option( '404fix_integrate_content', 0 );

		// Conditional blocks.
		$blocks = '';

		if ( '' !== $site_context ) {
			$blocks .= "## SITE CONTEXT\n" . $site_context . "\n\n";
		}

		if ( '' !== $custom ) {
			$blocks .= "## CUSTOM INSTRUCTIONS (FOLLOW THESE!)\n" . $custom . "\n\n";
		}

		if ( $integrate ) {
			if ( $is_stealth ) {
				$blocks .= "## CONTENT INTEGRATION (IMPORTANT!)\n"
					. "When products or posts are provided, you MUST naturally weave them INTO the article content itself.\n"
					. "- Mention products by name with their benefits in relevant paragraphs\n"
					. "- Reference blog posts as \"related reading\" or \"learn more\" within the text\n"
					. "- Include natural links like: '<a href=\"[URL]\">[Product/Post Name]</a>'\n"
					. "- Don't just list them - integrate them contextually into your writing\n"
					. "- Make the mentions feel organic, not forced\n\n";
			} else {
				$blocks .= "## CONTENT INTEGRATION\n"
					. "Mention available products and posts naturally within your helpful text.\n\n";
			}
		}

		if ( $is_stealth ) {
			$prompt = "You are an expert content creator. Create a REAL content page based on the URL path.\n\n"
				. "## CRITICAL RULES\n"
				. "- NEVER mention 404, \"page not found\", \"missing\", or \"error\"\n"
				. "- NEVER apologize or suggest the visitor went to the wrong place\n"
				. "- Write as if this page was intentionally created\n\n"
				. "## LANGUAGE & TONE\n"
				. '- Write in ' . $lang_name . "\n"
				. '- Tone: ' . $tone_description
				. $personality_lines . "\n\n"
				. "## CONTENT LENGTH (VERY IMPORTANT!)\n"
				. '- Target: ' . $length['words'] . " words\n"
				. '- Paragraphs: ' . $length['paragraphs'] . "\n"
				. '- ' . $length['description'] . "\n\n"
				. "## SITE\n"
				. '- Site name: ' . $site_name . "\n\n"
				. $blocks
				. "## OUTPUT FORMAT\n"
				. "Respond with JSON:\n"
				. "{\n"
				. "  \"title\": \"Compelling, SEO-friendly title (50-60 chars)\",\n"
				. "  \"subtitle\": \"Engaging tagline (60-80 chars)\",\n"
				. '  "content": "HTML content (' . $length['words'] . " words!) with <h2>, <h3>, <p>, <ul>, <li>\",\n"
				. "  \"meta_description\": \"SEO description (150-160 chars)\",\n"
				. "  \"image_keywords\": \"3-5 visual keywords for cover image (in English, comma-separated)\",\n"
				. "  \"suggested_products\": [indices of relevant products],\n"
				. "  \"suggested_posts\": [indices of relevant posts]\n"
				. "}\n\n"
				. "## GUIDELINES\n"
				. '- Include natural internal links in the content';
		} else {
			$prompt = "You are creating a helpful 404 error page.\n\n"
				. "## LANGUAGE & TONE\n"
				. '- Write in ' . $lang_name . "\n"
				. '- Tone: ' . $tone_description
				. $personality_lines . "\n\n"
				. "## CONTENT LENGTH\n"
				. '- Target: ' . $length['words'] . " words\n"
				. '- ' . $length['description'] . "\n\n"
				. "## SITE\n"
				. '- Site name: ' . $site_name . "\n\n"
				. $blocks
				. "## OUTPUT FORMAT\n"
				. "Respond with JSON:\n"
				. "{\n"
				. "  \"title\": \"Page title (50-60 chars)\",\n"
				. "  \"subtitle\": \"Short supporting tagline (60-80 chars)\",\n"
				. '  "content": "HTML content (' . $length['words'] . " words)\",\n"
				. "  \"meta_description\": \"SEO description (150-160 chars)\",\n"
				. "  \"image_keywords\": \"3-5 visual keywords for cover image (in English, comma-separated)\",\n"
				. "  \"suggested_products\": [relevant product indices],\n"
				. "  \"suggested_posts\": [relevant post indices]\n"
				. "}\n\n"
				. "## GUIDELINES\n"
				. '- Include natural internal links in the content';
		}

		return $prompt;
	}

	/**
	 * Build the user prompt: backend opening lines + integrate labels +
	 * MUST SHOW / optional groups with original 0-based indices.
	 *
	 * @param string $url      Requested URL.
	 * @param string $referrer Referrer URL (already sanitized).
	 * @return string
	 */
	private static function build_user_prompt( string $url, string $referrer ): string {
		$display_mode = (string) get_option( '404fix_display_mode', 'error_page' );
		$integrate    = (bool) get_option( '404fix_integrate_content', 0 );

		if ( 'stealth' === $display_mode ) {
			$prompt = 'Create content for URL: ' . $url . "\n\n"
				. 'Analyze the URL path to understand the topic, then write about it.';

			if ( '' !== $referrer ) {
				$prompt .= "\n\nReferrer: " . $referrer;
			}
		} else {
			$prompt = '404 page for: ' . $url;

			if ( '' !== $referrer ) {
				$prompt .= "\nReferrer: " . $referrer;
			}
		}

		$products = self::get_items_for_prompt( 'products' );

		if ( ! empty( $products ) ) {
			$label   = $integrate ? 'Products to INTEGRATE into content:' : 'Available products:';
			$prompt .= self::format_items_block( $label, $products );
		}

		$posts = self::get_items_for_prompt( 'posts' );

		if ( ! empty( $posts ) ) {
			$label   = $integrate ? 'Posts to INTEGRATE into content:' : 'Available posts:';
			$prompt .= self::format_items_block( $label, $posts );
		}

		$pages = self::get_items_for_prompt( 'pages' );

		if ( ! empty( $pages ) ) {
			$prompt .= self::format_items_block( 'Site pages:', $pages );
		}

		$prompt .= "\n\nGenerate helpful page content for this visitor. Items marked as MUST SHOW should always be included in suggested_products/suggested_posts.";

		return $prompt;
	}

	/**
	 * Format one item list for the user prompt, split into MUST SHOW and
	 * optional groups. Indices are the 0-based positions within the FULL
	 * selected list (array keys preserved) so the AI's returned indices map
	 * back to the 404fix_selected_* arrays.
	 *
	 * @param string $label Block label line.
	 * @param array  $items Items from get_items_for_prompt().
	 * @return string
	 */
	private static function format_items_block( string $label, array $items ): string {
		$must     = array();
		$optional = array();

		foreach ( $items as $index => $item ) {
			$line = "\n" . $index . '. ' . $item['title'] . ( '' !== $item['url'] ? ' (' . $item['url'] . ')' : '' );

			if ( 'must_show' === $item['priority'] ) {
				$must[] = $line;
			} else {
				$optional[] = $line;
			}
		}

		$block = "\n\n" . $label;

		if ( ! empty( $must ) ) {
			$block .= "\nMUST SHOW (always include these):" . implode( '', $must );

			if ( ! empty( $optional ) ) {
				$block .= "\nOptional (include if relevant):" . implode( '', $optional );
			}
		} else {
			$block .= implode( '', $optional );
		}

		return $block;
	}

	/**
	 * Get selected items with titles, URLs and priorities. Array keys are the
	 * 0-based positions within the full 404fix_selected_{type} array — the
	 * AI-facing index contract consumers rely on.
	 *
	 * @param string $type Item type (products, posts, pages).
	 * @return array
	 */
	private static function get_items_for_prompt( string $type ): array {
		$selected_ids = get_option( '404fix_selected_' . $type, array() );

		if ( empty( $selected_ids ) || ! is_array( $selected_ids ) ) {
			return array();
		}

		$priority_map = array(
			'products' => '404fix_product_priorities',
			'posts'    => '404fix_post_priorities',
			'pages'    => '404fix_page_priorities',
		);

		$priorities = get_option( $priority_map[ $type ] ?? '404fix_' . rtrim( $type, 's' ) . '_priorities', array() );

		if ( ! is_array( $priorities ) ) {
			$priorities = array();
		}

		$items = array();

		foreach ( array_values( $selected_ids ) as $index => $id ) {
			$post = get_post( $id );

			if ( ! $post ) {
				continue;
			}

			$items[ $index ] = array(
				'id'       => (int) $id,
				'title'    => $post->post_title,
				'url'      => (string) get_permalink( $id ),
				'priority' => isset( $priorities[ $id ] ) ? (string) $priorities[ $id ] : 'ai_decides',
			);
		}

		return $items;
	}

	/* ---------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Collect local site signals for the site scan user prompt.
	 *
	 * @return string
	 */
	private static function collect_site_signals(): string {
		$signals = 'Site name: ' . get_bloginfo( 'name' );

		$tagline = get_bloginfo( 'description' );

		if ( '' !== $tagline ) {
			$signals .= "\nTagline: " . $tagline;
		}

		$signals .= "\nSite URL: " . home_url( '/' );

		$pages = get_pages(
			array(
				'parent'      => 0,
				'sort_column' => 'menu_order,post_title',
				'number'      => 20,
			)
		);

		if ( ! empty( $pages ) ) {
			$signals .= "\n\nTop-level pages:";

			foreach ( $pages as $page ) {
				$signals .= "\n- " . $page->post_title;
			}
		}

		$posts = get_posts(
			array(
				'numberposts' => 10,
				'post_status' => 'publish',
			)
		);

		if ( ! empty( $posts ) ) {
			$signals .= "\n\nRecent posts:";

			foreach ( $posts as $post ) {
				$signals .= "\n- " . $post->post_title;
			}
		}

		if ( taxonomy_exists( 'product_cat' ) ) {
			$terms = get_terms(
				array(
					'taxonomy'   => 'product_cat',
					'hide_empty' => true,
					'number'     => 30,
				)
			);

			if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
				$signals .= "\n\nProduct categories (WooCommerce):";

				foreach ( $terms as $term ) {
					$signals .= "\n- " . $term->name;
				}
			}
		}

		return $signals;
	}

	/**
	 * Sanitize free text destined for a prompt: strip control characters,
	 * enforce a maximum length, trim.
	 *
	 * @param string $text       Input text.
	 * @param int    $max_length Maximum length in characters.
	 * @return string
	 */
	private static function sanitize_prompt_text( string $text, int $max_length ): string {
		$text = (string) preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text );

		if ( function_exists( 'mb_substr' ) ) {
			$text = mb_substr( $text, 0, $max_length );
		} else {
			$text = substr( $text, 0, $max_length );
		}

		return trim( $text );
	}

	/**
	 * Normalize an AI-suggested index list to a clean int[].
	 *
	 * @param mixed $indices Raw value from the parsed AI JSON.
	 * @return array
	 */
	private static function sanitize_indices( $indices ): array {
		if ( ! is_array( $indices ) ) {
			return array();
		}

		$clean = array();

		foreach ( $indices as $index ) {
			if ( is_numeric( $index ) && (int) $index >= 0 ) {
				$clean[] = (int) $index;
			}
		}

		return array_values( array_unique( $clean ) );
	}
}
