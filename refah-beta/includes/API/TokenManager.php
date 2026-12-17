<?php

declare(strict_types=1);

namespace Refah\Beta\API;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Security\Encryption;

final class TokenManager {

	private const LOCK_KEY       = 'rfb_token_lock';
	private const TOKEN_OPTION   = 'rfb_encrypted_access_token';
	private const EXPIRES_OPTION = 'rfb_token_expires_at';

	public function __construct(
		private readonly Authentication $authentication,
		private readonly Encryption $encryption
	) {}

	public function get_valid_token(): string {
		$expires = (int) get_option( self::EXPIRES_OPTION, 0 );
		$token   = $this->encryption->decrypt( (string) get_option( self::TOKEN_OPTION, '' ) );

		if ( '' !== $token && $expires > time() + 60 ) {
			return $token;
		}

		if ( 'yes' !== PluginSettings::get( 'auto_renew_token', 'yes' ) ) {
			return '';
		}

		return $this->renew_token();
	}

	public function renew_token(): string {
		if ( get_transient( self::LOCK_KEY ) ) {
			usleep( 200000 );
			$token = $this->encryption->decrypt( (string) get_option( self::TOKEN_OPTION, '' ) );

			return '' !== $token ? $token : '';
		}

		set_transient( self::LOCK_KEY, 1, 30 );

		try {
			$url          = PluginSettings::api_base() . (string) PluginSettings::get( 'token_path', '/connect/token' );
			$body         = $this->authentication->token_request_body();
			$content_type = $this->authentication->token_content_type();

			$args = array(
				'method'  => 'POST',
				'timeout' => (int) PluginSettings::get( 'request_timeout', 30 ),
				'headers' => array(
					'Content-Type' => $content_type,
					'Accept'       => 'application/json',
				),
				'body'    => 'application/json' === $content_type ? wp_json_encode( $body ) : $body,
			);

			$response = wp_remote_request( $url, $args );
			if ( is_wp_error( $response ) ) {
				return '';
			}

			$raw  = (string) wp_remote_retrieve_body( $response );
			$data = json_decode( $raw, true );
			if ( ! is_array( $data ) || empty( $data['access_token'] ) ) {
				return '';
			}

			$token      = (string) $data['access_token'];
			$expires_in = isset( $data['expires_in'] ) ? (int) $data['expires_in'] : 3600;

			update_option( self::TOKEN_OPTION, $this->encryption->encrypt( $token ), false );
			update_option( self::EXPIRES_OPTION, time() + max( 60, $expires_in - 30 ), false );

			return $token;
		} finally {
			delete_transient( self::LOCK_KEY );
		}
	}

	public function clear(): void {
		delete_option( self::TOKEN_OPTION );
		delete_option( self::EXPIRES_OPTION );
	}

	public function expires_at(): int {
		return (int) get_option( self::EXPIRES_OPTION, 0 );
	}
}