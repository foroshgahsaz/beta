<?php
declare(strict_types=1);
namespace Refah\Beta\Services;
use Refah\Beta\API\BetaApi;
use Refah\Beta\API\ResponseHandler;
use Refah\Beta\Core\ServiceContainer;
final class SaleInquiryService {
	public function __construct( private readonly ?BetaApi $api = null ) {}
	private function api(): BetaApi { return $this->api ?? ServiceContainer::instance()->beta_api(); }
	public function execute( ...$args ): ResponseHandler {
		return $this->api()->sale_inquiry_by_request_id( ...$args );
	}
}
