<?php
/**
 * Abstract AI provider + factory.
 *
 * All AI HTTP traffic in the plugin goes through a concrete subclass of this
 * class, directly from the WordPress server to the configured provider (BYOK).
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FourOhFourFix_AI_Provider
 */
abstract class FourOhFourFix_AI_Provider {

	/**
	 * HTTP timeout for provider calls, in seconds.
	 */
	const HTTP_TIMEOUT = 60;

	/**
	 * Plaintext API key.
	 *
	 * @var string
	 */
	protected $api_key;

	/**
	 * Configured model id ('' = provider default).
	 *
	 * @var string
	 */
	protected $model;

	/**
	 * Constructor.
	 *
	 * @param string $api_key Plaintext API key.
	 * @param string $model   Model id ('' = provider default).
	 */
	public function __construct( string $api_key, string $model = '' ) {
		$this->api_key = $api_key;
		$this->model   = trim( $model );
	}

	/**
	 * Run a single chat completion.
	 *
	 * @param string $system_prompt System prompt ('' = none).
	 * @param string $user_prompt   User prompt.
	 * @param array  $opts          Options: max_tokens (int), temperature (float), json_mode (bool).
	 * @return array|WP_Error array( 'content' => string, 'model' => string, 'input_tokens' => int, 'output_tokens' => int ).
	 */
	abstract public function chat( string $system_prompt, string $user_prompt, array $opts );

	/**
	 * Cheap API-key validation call.
	 *
	 * @return array array( 'valid' => bool, 'error' => string|null ).
	 */
	abstract public function validate_key(): array;

	/**
	 * Default model id for this provider.
	 *
	 * @return string
	 */
	abstract public function get_default_model(): string;

	/**
	 * Effective model id (configured or provider default).
	 *
	 * @return string
	 */
	public function get_model(): string {
		return ( '' !== $this->model ) ? $this->model : $this->get_default_model();
	}

	/**
	 * Factory: build the provider instance from plugin options.
	 *
	 * Reads 404fix_ai_provider (openai|anthropic|gemini|custom), the encrypted
	 * 404fix_api_key, 404fix_ai_model and (for 'custom') 404fix_ai_base_url.
	 *
	 * @return FourOhFourFix_AI_Provider|WP_Error Provider instance, or WP_Error when no key is configured.
	 */
	public static function get_instance() {
		if ( ! class_exists( 'FourOhFourFix_Crypto' ) ) {
			require_once __DIR__ . '/class-404fix-crypto.php';
		}

		$encrypted = (string) get_option( '404fix_api_key', '' );
		$api_key   = ( '' !== $encrypted ) ? FourOhFourFix_Crypto::decrypt( $encrypted ) : '';

		if ( '' === $api_key ) {
			return new WP_Error(
				'404fix_no_api_key',
				__( 'No AI provider API key configured. Add your API key in the 404Fix settings.', '404fix' )
			);
		}

		$provider_id = (string) get_option( '404fix_ai_provider', 'openai' );
		$model       = (string) get_option( '404fix_ai_model', '' );
		$base_url    = ( 'custom' === $provider_id ) ? (string) get_option( '404fix_ai_base_url', '' ) : '';

		return self::create( $provider_id, $api_key, $model, $base_url );
	}

	/**
	 * Build a provider instance from explicit values (used by get_instance()
	 * and by the admin "Test API key" flow before values are saved).
	 *
	 * @param string $provider_id openai|anthropic|gemini|custom.
	 * @param string $api_key     Plaintext API key.
	 * @param string $model       Model id ('' = provider default).
	 * @param string $base_url    Base URL for OpenAI-compatible custom providers.
	 * @return FourOhFourFix_AI_Provider
	 */
	public static function create( string $provider_id, string $api_key, string $model = '', string $base_url = '' ): FourOhFourFix_AI_Provider {
		switch ( $provider_id ) {
			case 'anthropic':
				if ( ! class_exists( 'FourOhFourFix_Provider_Anthropic' ) ) {
					require_once __DIR__ . '/providers/class-404fix-provider-anthropic.php';
				}
				return new FourOhFourFix_Provider_Anthropic( $api_key, $model );

			case 'gemini':
				if ( ! class_exists( 'FourOhFourFix_Provider_Gemini' ) ) {
					require_once __DIR__ . '/providers/class-404fix-provider-gemini.php';
				}
				return new FourOhFourFix_Provider_Gemini( $api_key, $model );

			case 'custom':
			case 'openai':
			default:
				if ( ! class_exists( 'FourOhFourFix_Provider_OpenAI' ) ) {
					require_once __DIR__ . '/providers/class-404fix-provider-openai.php';
				}
				return new FourOhFourFix_Provider_OpenAI( $api_key, $model, $base_url );
		}
	}

	/**
	 * Sanitize a custom provider base URL.
	 *
	 * Only http/https URLs with a non-empty host are accepted; anything else
	 * (ftp:, mailto:, javascript:, scheme-less values, ...) returns ''.
	 * Internal/LAN hosts are allowed by design — local LLM servers such as
	 * Ollama or LM Studio legitimately run on localhost/private addresses.
	 *
	 * @param mixed $value Raw base URL input.
	 * @return string Sanitized URL or '' when invalid.
	 */
	public static function sanitize_base_url( $value ): string {
		$value = esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );

		if ( '' === $value ) {
			return '';
		}

		$parts = wp_parse_url( $value );

		if ( empty( $parts['scheme'] )
			|| ! in_array( strtolower( (string) $parts['scheme'] ), array( 'http', 'https' ), true )
			|| empty( $parts['host'] )
		) {
			return '';
		}

		return $value;
	}

	/**
	 * Robust JSON extraction from model output.
	 *
	 * Strips ```json fences and extracts from the first '{' to the last '}'.
	 *
	 * @param string $text Raw model output.
	 * @return array|null Decoded JSON object, or null on failure.
	 */
	public static function extract_json( string $text ) {
		$text = trim( $text );

		if ( '' === $text ) {
			return null;
		}

		// Strip markdown code fences (```json ... ``` or ``` ... ```).
		$text = preg_replace( '/^```(?:json)?\s*/i', '', $text );
		$text = preg_replace( '/\s*```\s*$/', '', $text );

		$start = strpos( $text, '{' );
		$end   = strrpos( $text, '}' );

		if ( false === $start || false === $end || $end <= $start ) {
			return null;
		}

		$decoded = json_decode( substr( $text, $start, $end - $start + 1 ), true );

		return is_array( $decoded ) ? $decoded : null;
	}

	/**
	 * POST a JSON body and decode the JSON response.
	 *
	 * @param string $url     Endpoint URL.
	 * @param array  $headers Request headers.
	 * @param array  $body    Request body (will be JSON-encoded).
	 * @return array|WP_Error array( 'code' => int, 'data' => array ) or WP_Error on transport failure.
	 */
	protected function post_json( string $url, array $headers, array $body ) {
		$response = wp_remote_post(
			$url,
			array(
				'timeout' => self::HTTP_TIMEOUT,
				'headers' => $headers,
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'data' => is_array( $data ) ? $data : array(),
		);
	}

	/**
	 * Build a WP_Error for a non-200 provider response.
	 *
	 * @param int    $code    HTTP status code.
	 * @param string $message Provider error message ('' = unknown).
	 * @return WP_Error
	 */
	protected function http_error( int $code, string $message = '' ): WP_Error {
		if ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'AI provider request failed (HTTP %d).', '404fix' ), $code );
		}

		return new WP_Error( '404fix_provider_error', $message, array( 'status' => $code ) );
	}
}
