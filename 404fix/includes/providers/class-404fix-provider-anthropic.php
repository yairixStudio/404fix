<?php
/**
 * Anthropic (Claude) provider.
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
 * Class FourOhFourFix_Provider_Anthropic
 */
class FourOhFourFix_Provider_Anthropic extends FourOhFourFix_AI_Provider {

	/**
	 * Messages API endpoint.
	 */
	const API_URL = 'https://api.anthropic.com/v1/messages';

	/**
	 * API version header value.
	 */
	const API_VERSION = '2023-06-01';

	/**
	 * Default model.
	 */
	const DEFAULT_MODEL = 'claude-haiku-4-5-20251001';

	/**
	 * Default model id.
	 *
	 * @return string
	 */
	public function get_default_model(): string {
		return self::DEFAULT_MODEL;
	}

	/**
	 * Run a chat completion via the Messages API.
	 *
	 * Anthropic has no native JSON mode: when json_mode is requested, a strict
	 * JSON-only instruction is appended to the system prompt and the caller
	 * uses the shared JSON extractor on the returned content.
	 *
	 * @param string $system_prompt System prompt ('' = none).
	 * @param string $user_prompt   User prompt.
	 * @param array  $opts          max_tokens (int), temperature (float), json_mode (bool).
	 * @return array|WP_Error
	 */
	public function chat( string $system_prompt, string $user_prompt, array $opts ) {
		$system = $system_prompt;

		if ( ! empty( $opts['json_mode'] ) ) {
			$system = trim( $system . "\n\nRespond with ONLY a valid JSON object. Do not include markdown code fences, explanations, or any text outside the JSON object." );
		}

		$body = array(
			'model'      => $this->get_model(),
			'max_tokens' => isset( $opts['max_tokens'] ) ? (int) $opts['max_tokens'] : 1000,
			'messages'   => array(
				array(
					'role'    => 'user',
					'content' => $user_prompt,
				),
			),
		);

		// Newer Claude models (Opus 4.7+, Opus 5, Sonnet 5, Fable/Mythos 5)
		// reject sampling parameters with HTTP 400 — only send 'temperature'
		// to models that still accept it.
		if ( $this->model_supports_temperature( $this->get_model() ) ) {
			$body['temperature'] = isset( $opts['temperature'] ) ? (float) $opts['temperature'] : 0.7;
		}

		if ( '' !== $system ) {
			$body['system'] = $system;
		}

		$result = $this->post_json(
			self::API_URL,
			array(
				'x-api-key'         => $this->api_key,
				'anthropic-version' => self::API_VERSION,
				'content-type'      => 'application/json',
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

		$content = '';

		if ( isset( $data['content'] ) && is_array( $data['content'] ) ) {
			foreach ( $data['content'] as $block ) {
				if ( isset( $block['type'], $block['text'] ) && 'text' === $block['type'] ) {
					$content .= (string) $block['text'];
				}
			}
		}

		if ( '' === $content ) {
			return new WP_Error( '404fix_provider_error', __( 'Empty response from AI provider.', '404fix' ) );
		}

		return array(
			'content'       => $content,
			'model'         => isset( $data['model'] ) ? (string) $data['model'] : $this->get_model(),
			'input_tokens'  => isset( $data['usage']['input_tokens'] ) ? (int) $data['usage']['input_tokens'] : 0,
			'output_tokens' => isset( $data['usage']['output_tokens'] ) ? (int) $data['usage']['output_tokens'] : 0,
		);
	}

	/**
	 * Whether a Claude model still accepts the 'temperature' sampling
	 * parameter. Sampling parameters were removed on Claude Opus 4.7/4.8,
	 * Claude Opus 5, Claude Sonnet 5, and Claude Fable/Mythos 5 — sending
	 * them returns HTTP 400. Older models (Haiku 4.5, Sonnet 4.6, Opus 4.6
	 * and earlier) still accept them.
	 *
	 * @param string $model Model id.
	 * @return bool
	 */
	private function model_supports_temperature( string $model ): bool {
		$no_sampling_prefixes = array(
			'claude-opus-4-7',
			'claude-opus-4-8',
			'claude-opus-5',
			'claude-sonnet-5',
			'claude-fable-5',
			'claude-mythos',
		);

		foreach ( $no_sampling_prefixes as $prefix ) {
			if ( 0 === strpos( $model, $prefix ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Cheap key validation: minimal 1-token messages call.
	 *
	 * @return array array( 'valid' => bool, 'error' => string|null ).
	 */
	public function validate_key(): array {
		$result = $this->post_json(
			self::API_URL,
			array(
				'x-api-key'         => $this->api_key,
				'anthropic-version' => self::API_VERSION,
				'content-type'      => 'application/json',
			),
			array(
				'model'      => $this->get_model(),
				'max_tokens' => 1,
				'messages'   => array(
					array(
						'role'    => 'user',
						'content' => 'Hi',
					),
				),
			)
		);

		if ( is_wp_error( $result ) ) {
			return array(
				'valid' => false,
				'error' => $result->get_error_message(),
			);
		}

		if ( 200 === $result['code'] ) {
			return array(
				'valid' => true,
				'error' => null,
			);
		}

		if ( 401 === $result['code'] ) {
			return array(
				'valid' => false,
				'error' => __( 'Invalid API key.', '404fix' ),
			);
		}

		$message = isset( $result['data']['error']['message'] ) ? (string) $result['data']['error']['message'] : '';

		if ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'API key validation failed (HTTP %d).', '404fix' ), $result['code'] );
		}

		return array(
			'valid' => false,
			'error' => $message,
		);
	}
}
