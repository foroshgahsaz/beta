<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\API\Authentication;
use Refah\Beta\API\TokenManager;
use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Database\Migration;
use Refah\Beta\Security\Permissions;

final class ToolsPage {

	public static function render(): void {
		Permissions::require_manage();

		if ( isset( $_POST['rfb_test_token'] ) && check_admin_referer( 'rfb_tools' ) ) {
			$auth  = new Authentication( ServiceContainer::instance()->encryption() );
			$token = new TokenManager( $auth, ServiceContainer::instance()->encryption() );
			$auth->set_token_manager( $token );
			$value = $token->renew_token();
			echo '<div class="notice notice-info"><p>' . esc_html( $value ? __( 'توکن دریافت شد.', 'refah-beta' ) : __( 'دریافت توکن ناموفق.', 'refah-beta' ) ) . '</p></div>';
		}
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<h1><?php esc_html_e( 'ابزارها و تشخیص', 'refah-beta' ); ?></h1>
			<ul>
				<li><?php esc_html_e( 'نسخه افزونه:', 'refah-beta' ); ?> <?php echo esc_html( RFB_VERSION ); ?></li>
				<li>PHP: <?php echo esc_html( PHP_VERSION ); ?></li>
				<li>WordPress: <?php echo esc_html( get_bloginfo( 'version' ) ); ?></li>
				<li>WooCommerce: <?php echo defined( 'WC_VERSION' ) ? esc_html( WC_VERSION ) : '—'; ?></li>
				<li><?php esc_html_e( 'جداول DB:', 'refah-beta' ); ?> <?php echo Migration::is_complete( $GLOBALS['wpdb']->prefix ) ? 'OK' : '—'; ?></li>
			</ul>
			<form method="post"><?php wp_nonce_field( 'rfb_tools' ); ?>
				<button class="button button-primary" type="submit" name="rfb_test_token" value="1"><?php esc_html_e( 'تست دریافت توکن (بدون تراکنش مالی)', 'refah-beta' ); ?></button>
			</form>
		</div>
		<?php
	}
}