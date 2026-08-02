<?php
/**
 * OpenAI provider (also powers "Custom (OpenAI-compatible)" endpoints such as
 * Ollama, LM Studio and OpenRouter via a configurable base URL).
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'FourOhFourFix_AI_Provider' ) ) {
	require_once dirname( __DIR__ ) . '/class-404fix-ai-provider.php';
}

/**
 * Class FourOhFourFix_Provider_OpenAI
 */
class FourOhFourFix_Provider_OpenAI extends FourOhFourFix_AI_Provider {

	/**
	 * Default API base URL.
	 */
	const DEFAULT_BASE_URL = 'https://api.openai.com/v1';

	/**
	 * Default model.
	 */
	const DEFAULT_MODEL = 'gpt-4o-mini';

	/**
	 * API base URL (no trailing slash).
	 *
	 * @var string
	 */
	protected $base_url;

	/**
	 * Constructor.
	 *
	 * @param string $api_key  Plaintext API key.
	 * @param string $model    Model id ('' = default).
	 * @param string $base_url Base URL override (404fix_ai_base_url) for OpenAI-compatible servers; '' = api.openai.com.
	 */
	public function __construct( string $api_key, string $model = '', string $base_url = '' ) {
		parent::__construct( $api_key, $model );

		$base_url       = untrailingslashit( trim( $base_url ) );
		$this->base_url = ( '' !== $base_url ) ? $base_url : self::DEFAULT_BASE_URL;
	}

	/**
	 * Default model id.
	 *
	 * @return string
	 */
	public function get_default_model(): string {
		return self::DEFAULT_MODEL;
	}

	/**
	 * Run a chat completion via POST {base_url}/chat/completions.
	 *
	 * @param string $system_prompt System prompt ('' = none).
	 * @param string $user_prompt   User prompt.
	 * @param array  $opts          max_tokens (int), temperature (float), json_mode (bool).
	 * @return array|WP_Error
	 */
	public function chat( string $system_prompt, string $user_prompt, array $opts ) {
		$messages = array();

		if ( '' !== $system_prompt ) {
			$messages[] = array(
				'role'    => 'system',
				'content' => $system_prompt,
			);
		}

		$messages[] = array(
			'role'    => 'user',
			'content' => $user_prompt,
		);

		$body = array(
			'model'       => $this->get_model(),
			'messages'    => $messages,
			'max_tokens'  => isset( $opts['max_tokens'] ) ? (int) $opts['max_tokens'] : 1000,
			'temperature' => isset( $opts['temperature'] ) ? (float) $opts['temperature'] : 0.7,
		);

		if ( ! empty( $opts['json_mode'] ) ) {
			$body['response_format'] = array( 'type' => 'json_object' );
		}

		$result = $this->post_json(
			$this->base_url . '/chat/completions',
			array(
				'Authorization' => 'Bearer ' . $this->api_key,
				'Content-Type'  => 'application/json',
			),
			$body
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$data = $result['data'];

		if ( 200 !== $result['code'] ) {
			$message = isset( $data['error']['message'] ) ? (string) $data['error']['message'] : '';
			return $this->http_error( $result['code'], $message );
		}

		$content = isset( $data['choices'][0]['message']['content'] ) ? (string) $data['choices'][0]['message']['content'] : '';

		if ( '' === $content ) {
			return new WP_Error( '404fix_provider_error', __( 'Empty response from AI provider.', '404fix' ) );
		}

		return array(
			'content'       => $content,
			'model'         => isset( $data['model'] ) ? (string) $data['model'] : $this->get_model(),
			'input_tokens'  => isset( $data['usage']['prompt_tokens'] ) ? (int) $data['usage']['prompt_tokens'] : 0,
			'output_tokens' => isset( $data['usage']['completion_tokens'] ) ? (int) $data['usage']['completion_tokens'] : 0,
		);
	}

	/**
	 * Cheap key validation: GET {base_url}/models.
	 *
	 * @return array array( 'valid' => bool, 'error' => string|null ).
	 */
	public function validate_key(): array {
		$response = wp_remote_get(
			$this->base_url . '/models',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->api_key,
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'valid' => false,
				'error' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 200 === $code ) {
			return array(
				'valid' => true,
				'error' => null,
			);
		}

		if ( 401 === $code ) {
			return array(
				'valid' => false,
				'error' => __( 'Invalid API key.', '404fix' ),
			);
		}

		return array(
			'valid' => false,
			/* translators: %d: HTTP status code. */
			'error' => sprintf( __( 'API key validation failed (HTTP %d).', '404fix' ), $code ),
		);
	}
}
