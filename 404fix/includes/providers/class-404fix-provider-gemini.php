<?php
/**
 * Google Gemini provider.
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
 * Class FourOhFourFix_Provider_Gemini
 */
class FourOhFourFix_Provider_Gemini extends FourOhFourFix_AI_Provider {

	/**
	 * API base URL.
	 */
	const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

	/**
	 * Default model.
	 */
	const DEFAULT_MODEL = 'gemini-2.5-flash';

	/**
	 * Default model id.
	 *
	 * @return string
	 */
	public function get_default_model(): string {
		return self::DEFAULT_MODEL;
	}

	/**
	 * Run a chat completion via {model}:generateContent.
	 *
	 * @param string $system_prompt System prompt ('' = none).
	 * @param string $user_prompt   User prompt.
	 * @param array  $opts          max_tokens (int), temperature (float), json_mode (bool).
	 * @return array|WP_Error
	 */
	public function chat( string $system_prompt, string $user_prompt, array $opts ) {
		$generation_config = array(
			'maxOutputTokens' => isset( $opts['max_tokens'] ) ? (int) $opts['max_tokens'] : 1000,
			'temperature'     => isset( $opts['temperature'] ) ? (float) $opts['temperature'] : 0.7,
		);

		if ( ! empty( $opts['json_mode'] ) ) {
			$generation_config['responseMimeType'] = 'application/json';
		}

		$body = array(
			'contents'         => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => $user_prompt ),
					),
				),
			),
			'generationConfig' => $generation_config,
		);

		if ( '' !== $system_prompt ) {
			$body['systemInstruction'] = array(
				'parts' => array(
					array( 'text' => $system_prompt ),
				),
			);
		}

		$result = $this->post_json(
			$this->get_endpoint( $this->get_model() ),
			array(
				'x-goog-api-key' => $this->api_key,
				'Content-Type'   => 'application/json',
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

		if ( isset( $data['candidates'][0]['content']['parts'] ) && is_array( $data['candidates'][0]['content']['parts'] ) ) {
			foreach ( $data['candidates'][0]['content']['parts'] as $part ) {
				if ( isset( $part['text'] ) ) {
					$content .= (string) $part['text'];
				}
			}
		}

		if ( '' === $content ) {
			return new WP_Error( '404fix_provider_error', __( 'Empty response from AI provider.', '404fix' ) );
		}

		return array(
			'content'       => $content,
			'model'         => isset( $data['modelVersion'] ) ? (string) $data['modelVersion'] : $this->get_model(),
			'input_tokens'  => isset( $data['usageMetadata']['promptTokenCount'] ) ? (int) $data['usageMetadata']['promptTokenCount'] : 0,
			'output_tokens' => isset( $data['usageMetadata']['candidatesTokenCount'] ) ? (int) $data['usageMetadata']['candidatesTokenCount'] : 0,
		);
	}

	/**
	 * Cheap key validation: minimal 1-token generateContent call.
	 *
	 * @return array array( 'valid' => bool, 'error' => string|null ).
	 */
	public function validate_key(): array {
		$result = $this->post_json(
			$this->get_endpoint( $this->get_model() ),
			array(
				'x-goog-api-key' => $this->api_key,
				'Content-Type'   => 'application/json',
			),
			array(
				'contents'         => array(
					array(
						'role'  => 'user',
						'parts' => array(
							array( 'text' => 'Hi' ),
						),
					),
				),
				'generationConfig' => array(
					'maxOutputTokens' => 1,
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

		$message = isset( $result['data']['error']['message'] ) ? (string) $result['data']['error']['message'] : '';

		if ( in_array( $result['code'], array( 400, 401, 403 ), true ) && ( '' === $message || false !== stripos( $message, 'api key' ) ) ) {
			return array(
				'valid' => false,
				'error' => __( 'Invalid API key.', '404fix' ),
			);
		}

		if ( '' === $message ) {
			/* translators: %d: HTTP status code. */
			$message = sprintf( __( 'API key validation failed (HTTP %d).', '404fix' ), $result['code'] );
		}

		return array(
			'valid' => false,
			'error' => $message,
		);
	}

	/**
	 * Build the generateContent endpoint URL for a model.
	 *
	 * @param string $model Model id.
	 * @return string
	 */
	private function get_endpoint( string $model ): string {
		return self::API_BASE . rawurlencode( $model ) . ':generateContent';
	}
}
