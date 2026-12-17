<?php
declare(strict_types=1);
namespace Refah\Beta\Services;
use Refah\Beta\API\Authentication;
use Refah\Beta\API\TokenManager;
use Refah\Beta\Core\ServiceContainer;
final class TokenAuthenticationService {
	public function renew(): string {
		$encryption = ServiceContainer::instance()->encryption();
		$auth = new Authentication( $encryption );
		$token = new TokenManager( $auth, $encryption );
		$auth->set_token_manager( $token );
		return $token->renew_token();
	}
}
