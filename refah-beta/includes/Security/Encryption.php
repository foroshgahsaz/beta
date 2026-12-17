<?php

declare(strict_types=1);

namespace Refah\Beta\Security;

/**
 * Encrypt sensitive option values using WordPress salts.
 */
final class Encryption {

	private const CIPHER = 'aes-256-gcm';

	public function encrypt( string $plaintext ): string {
		if ( '' === $plaintext ) {
			return '';
		}

		$key = $this->derive_key();
		$iv  = random_bytes( 12 );
		$tag = '';

		$ciphertext = openssl_encrypt( $plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
		if ( false === $ciphertext ) {
			return '';
		}

		return base64_encode( $iv . $tag . $ciphertext );
	}

	public function decrypt( string $payload ): string {
		if ( '' === $payload ) {
			return '';
		}

		$raw = base64_decode( $payload, true );
		if ( false === $raw || strlen( $raw ) < 28 ) {
			return '';
		}

		$key        = $this->derive_key();
		$iv         = substr( $raw, 0, 12 );
		$tag        = substr( $raw, 12, 16 );
		$ciphertext = substr( $raw, 28 );

		$plain = openssl_decrypt( $ciphertext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag );

		return false === $plain ? '' : $plain;
	}

	private function derive_key(): string {
		return hash( 'sha256', wp_salt( 'auth' ) . 'refah-beta-v1', true );
	}
}