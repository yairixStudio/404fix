<?php
/**
 * API key encryption / decryption.
 *
 * Formats:
 * - v2  : 'v2:'  . base64( nonce . ciphertext )            — libsodium secretbox (preferred).
 * - v2g : 'v2g:' . base64( iv . ciphertext . tag )         — openssl AES-256-GCM fallback.
 * - v1  : base64( iv . base64-ciphertext )                 — legacy AES-256-CBC (decrypt-only, for migration).
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class FourOhFourFix_Crypto
 */
class FourOhFourFix_Crypto {

	/**
	 * Prefix for the sodium secretbox format.
	 */
	const PREFIX_V2 = 'v2:';

	/**
	 * Prefix for the openssl AES-256-GCM fallback format.
	 */
	const PREFIX_V2G = 'v2g:';

	/**
	 * GCM IV length in bytes.
	 */
	const GCM_IV_LENGTH = 12;

	/**
	 * GCM auth tag length in bytes.
	 */
	const GCM_TAG_LENGTH = 16;

	/**
	 * Encrypt a plaintext string for storage.
	 *
	 * Uses libsodium secretbox when available ('v2:'), otherwise
	 * openssl AES-256-GCM ('v2g:').
	 *
	 * @param string $plaintext The plaintext to encrypt.
	 * @return string Encrypted value with version prefix, or '' on failure.
	 */
	public static function encrypt( string $plaintext ): string {
		if ( '' === $plaintext ) {
			return '';
		}

		if ( function_exists( 'sodium_crypto_secretbox' ) ) {
			try {
				$key        = self::get_sodium_key();
				$nonce      = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
				$ciphertext = sodium_crypto_secretbox( $plaintext, $nonce, $key );

				return self::PREFIX_V2 . base64_encode( $nonce . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			} catch ( Exception $e ) {
				// Fall through to the openssl path.
				unset( $e );
			}
		}

		if ( function_exists( 'openssl_encrypt' ) ) {
			$key = self::get_openssl_key();

			try {
				$iv = random_bytes( self::GCM_IV_LENGTH );
			} catch ( Exception $e ) {
				return '';
			}

			$tag        = '';
			$ciphertext = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', self::GCM_TAG_LENGTH );

			if ( false === $ciphertext ) {
				return '';
			}

			return self::PREFIX_V2G . base64_encode( $iv . $ciphertext . $tag ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		return '';
	}

	/**
	 * Decrypt a stored value.
	 *
	 * Handles 'v2:' (sodium), 'v2g:' (openssl GCM) and the legacy v1
	 * AES-256-CBC format (no prefix) transparently for migration.
	 *
	 * @param string $stored The stored (encrypted) value.
	 * @return string Decrypted plaintext, or '' on failure.
	 */
	public static function decrypt( string $stored ): string {
		if ( '' === $stored ) {
			return '';
		}

		if ( 0 === strpos( $stored, self::PREFIX_V2 ) ) {
			return self::decrypt_v2( substr( $stored, strlen( self::PREFIX_V2 ) ) );
		}

		if ( 0 === strpos( $stored, self::PREFIX_V2G ) ) {
			return self::decrypt_v2g( substr( $stored, strlen( self::PREFIX_V2G ) ) );
		}

		return self::decrypt_v1( $stored );
	}

	/**
	 * Decrypt the sodium secretbox format.
	 *
	 * @param string $payload Base64 payload (nonce . ciphertext).
	 * @return string Plaintext or '' on failure.
	 */
	private static function decrypt_v2( string $payload ): string {
		if ( ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return '';
		}

		$raw = base64_decode( $payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}

		$nonce      = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$ciphertext = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );

		try {
			$plaintext = sodium_crypto_secretbox_open( $ciphertext, $nonce, self::get_sodium_key() );
		} catch ( Exception $e ) {
			return '';
		}

		return ( false === $plaintext ) ? '' : $plaintext;
	}

	/**
	 * Decrypt the openssl AES-256-GCM fallback format.
	 *
	 * @param string $payload Base64 payload (iv . ciphertext . tag).
	 * @return string Plaintext or '' on failure.
	 */
	private static function decrypt_v2g( string $payload ): string {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw = base64_decode( $payload, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw || strlen( $raw ) <= self::GCM_IV_LENGTH + self::GCM_TAG_LENGTH ) {
			return '';
		}

		$iv         = substr( $raw, 0, self::GCM_IV_LENGTH );
		$tag        = substr( $raw, -self::GCM_TAG_LENGTH );
		$ciphertext = substr( $raw, self::GCM_IV_LENGTH, strlen( $raw ) - self::GCM_IV_LENGTH - self::GCM_TAG_LENGTH );

		$plaintext = openssl_decrypt( $ciphertext, 'aes-256-gcm', self::get_openssl_key(), OPENSSL_RAW_DATA, $iv, $tag );

		return ( false === $plaintext ) ? '' : $plaintext;
	}

	/**
	 * Decrypt the legacy v1 format: base64( iv . openssl AES-256-CBC base64 output ),
	 * key = wp_salt( 'auth' ).
	 *
	 * @param string $stored The stored legacy value.
	 * @return string Plaintext or '' on failure.
	 */
	private static function decrypt_v1( string $stored ): string {
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}

		$raw = base64_decode( $stored, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $raw ) {
			return '';
		}

		$iv_length = openssl_cipher_iv_length( 'AES-256-CBC' );

		if ( false === $iv_length || strlen( $raw ) <= $iv_length ) {
			return '';
		}

		$iv         = substr( $raw, 0, $iv_length );
		$ciphertext = substr( $raw, $iv_length );

		$plaintext = openssl_decrypt( $ciphertext, 'AES-256-CBC', wp_salt( 'auth' ), 0, $iv );

		return ( false === $plaintext ) ? '' : $plaintext;
	}

	/**
	 * Derive the sodium secretbox key from WordPress salts.
	 *
	 * @return string Raw key bytes.
	 */
	private static function get_sodium_key(): string {
		return sodium_crypto_generichash(
			wp_salt( 'auth' ) . wp_salt( 'secure_auth' ),
			'',
			SODIUM_CRYPTO_SECRETBOX_KEYBYTES
		);
	}

	/**
	 * Derive the 32-byte AES-256-GCM key from WordPress salts.
	 *
	 * @return string Raw key bytes.
	 */
	private static function get_openssl_key(): string {
		return hash( 'sha256', wp_salt( 'auth' ) . wp_salt( 'secure_auth' ), true );
	}
}
