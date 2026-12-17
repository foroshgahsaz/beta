<?php

declare(strict_types=1);

namespace Refah\Beta\Security;

final class Permissions {

	public const CAP_MANAGE = 'manage_woocommerce';

	public static function can_manage(): bool {
		return current_user_can( self::CAP_MANAGE );
	}

	public static function require_manage(): void {
		if ( ! self::can_manage() ) {
			wp_die( esc_html__( 'شما اجازه دسترسی ندارید.', 'refah-beta' ), 403 );
		}
	}
}