<?php

declare(strict_types=1);

namespace Refah\Beta\API;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Security\Encryption;

final class Authentication {

	private ?TokenManager $token_manager = null;

	public function __construct( private readonly Encryption $encryption ) {}

	public function set_token_manager( TokenManager $token_manager ): void {
		$this->token_manager = $token_manager;
	}

	/**
	 * @return array<string, string>
	 */
	public function headers_for_api(): array {
		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);

		$api_key = $this->encryption->decrypt( (string) PluginSettings::get( 'api_key_enc', '' ) );
		if ( '' !== $api_key ) {
			$headers['apikey'] = $api_key;
		}

		$terminal = (string) PluginSettings::get( 'terminal_name', '' );
		if ( '' === $terminal ) {
			$terminal = (string) PluginSettings::get( 'client_id', '' );
		}
		if ( '' !== $terminal ) {
			$headers['TerminalName'] = $terminal;
		}

		$mode  = (string) PluginSettings::get( 'api_auth_header_mode', 'bearer' );
		$token = null !== $this->token_manager ? $this->token_manager->get_valid_token() : '';

		if ( 'literal_true' === $mode ) {
			$headers['Authorization'] = 'true';
		} elseif ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		return $headers;
	}

	/**
	 * @return array<string, string>
	 */
	public function token_request_body(): array {
		return array(
			'grant_type'    => (string) PluginSettings::get( 'grant_type', 'client_credentials' ),
			'client_id'     => (string) PluginSettings::get( 'client_id', '' ),
			'client_secret' => $this->encryption->decrypt( (string) PluginSettings::get( 'client_secret_enc', '' ) ),
		);
	}

	public function token_content_type(): string {
		return 'json' === (string) PluginSettings::get( 'token_request_format', 'form' )
			? 'application/json'
			: 'application/x-www-form-urlencoded';
	}
}