<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Security\Encryption;
use Refah\Beta\Security\Permissions;

final class SettingsPage {

	public static function render(): void {
		Permissions::require_manage();

		if ( isset( $_POST['rfb_apply_bank_profile'] ) && check_admin_referer( 'rfb_settings' ) ) {
			PluginSettings::update( PluginSettings::production_profile() );
			echo '<div class="notice notice-success"><p>' . esc_html__( 'پروفایل استاندارد بانک اعمال شد.', 'refah-beta' ) . '</p></div>';
		}

		if ( isset( $_POST['rfb_save_settings'] ) && check_admin_referer( 'rfb_settings' ) ) {
			self::save();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'ذخیره شد.', 'refah-beta' ) . '</p></div>';
		}

		$s     = PluginSettings::all();
		$is_bank = isset( $_GET['page'] ) && 'rfb-settings-bank' === $_GET['page'];
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<div class="rfb-hero">
				<h1><?php echo esc_html( $is_bank ? __( 'تنظیمات اتصال بانک', 'refah-beta' ) : __( 'تنظیمات فروش اعتباری', 'refah-beta' ) ); ?></h1>
				<p><?php echo esc_html( $is_bank ? __( 'اتصال امن به API بانک رفاه – بتا', 'refah-beta' ) : __( 'قوانین فروش اعتباری و محدودیت اقساط در فروشگاه', 'refah-beta' ) ); ?></p>
			</div>
			<form method="post">
				<?php wp_nonce_field( 'rfb_settings' ); ?>
				<table class="form-table">
					<?php if ( $is_bank ) : ?>
						<tr><th><?php esc_html_e( 'فعال‌سازی درگاه', 'refah-beta' ); ?></th><td><label><input type="checkbox" name="gateway_enabled" value="yes" <?php checked( $s['gateway_enabled'], 'yes' ); ?> /> <?php esc_html_e( 'فعال', 'refah-beta' ); ?></label></td></tr>
						<tr><th><?php esc_html_e( 'آدرس پایه API', 'refah-beta' ); ?></th><td><input class="regular-text" name="api_base_url" value="<?php echo esc_attr( (string) $s['api_base_url'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'مسیر توکن', 'refah-beta' ); ?></th><td><input class="regular-text" name="token_path" value="<?php echo esc_attr( (string) $s['token_path'] ); ?>" /></td></tr>
						<tr><th>Client ID</th><td><input class="regular-text" name="client_id" value="<?php echo esc_attr( (string) $s['client_id'] ); ?>" /></td></tr>
						<tr><th>Client Secret</th><td><input type="password" class="regular-text" name="client_secret" value="" placeholder="********" /></td></tr>
						<tr><th>API Key</th><td><input type="password" class="regular-text" name="api_key" value="" placeholder="********" /></td></tr>
						<tr><th>Terminal Name</th><td><input class="regular-text" name="terminal_name" value="<?php echo esc_attr( (string) $s['terminal_name'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'فرمت درخواست توکن', 'refah-beta' ); ?></th><td><select name="token_request_format"><option value="form" <?php selected( $s['token_request_format'], 'form' ); ?>>form</option><option value="json" <?php selected( $s['token_request_format'], 'json' ); ?>>json</option></select></td></tr>
						<tr><th><?php esc_html_e( 'حالت هدر Authorization', 'refah-beta' ); ?></th><td><select name="api_auth_header_mode"><option value="bearer" <?php selected( $s['api_auth_header_mode'], 'bearer' ); ?>>Bearer</option><option value="literal_true" <?php selected( $s['api_auth_header_mode'], 'literal_true' ); ?>>true (نمونه cURL)</option></select></td></tr>
						<tr><th><?php esc_html_e( 'متد دریافت اقساط', 'refah-beta' ); ?></th><td><select name="installments_http_method"><option value="GET" <?php selected( $s['installments_http_method'], 'GET' ); ?>>GET</option><option value="POST" <?php selected( $s['installments_http_method'], 'POST' ); ?>>POST</option></select></td></tr>
						<tr><th><?php esc_html_e( 'واحد مبلغ بانک', 'refah-beta' ); ?></th><td><select name="amount_unit"><option value="rial" <?php selected( $s['amount_unit'], 'rial' ); ?>>ریال</option><option value="toman" <?php selected( $s['amount_unit'], 'toman' ); ?>>تومان</option></select></td></tr>
					<?php else : ?>
						<tr><th><?php esc_html_e( 'عنوان درگاه', 'refah-beta' ); ?></th><td><input class="regular-text" name="gateway_title" value="<?php echo esc_attr( (string) $s['gateway_title'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'توضیح درگاه', 'refah-beta' ); ?></th><td><textarea class="large-text" name="gateway_description"><?php echo esc_textarea( (string) $s['gateway_description'] ); ?></textarea></td></tr>
						<tr><th><?php esc_html_e( 'حداقل مبلغ (بانک)', 'refah-beta' ); ?></th><td><input type="number" name="min_amount" value="<?php echo esc_attr( (string) $s['min_amount'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'حداکثر مبلغ (بانک)', 'refah-beta' ); ?></th><td><input type="number" name="max_amount" value="<?php echo esc_attr( (string) $s['max_amount'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'اقساط پیش‌فرض', 'refah-beta' ); ?></th><td><input type="number" name="default_installments" value="<?php echo esc_attr( (string) $s['default_installments'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'گزینه‌های مجاز اقساط', 'refah-beta' ); ?></th><td>
							<input class="large-text" name="allowed_installment_counts" value="<?php echo esc_attr( (string) ( $s['allowed_installment_counts'] ?? '' ) ); ?>" placeholder="6,12,24" />
							<p class="description"><?php esc_html_e( 'فقط این تعدادها در پاپ‌آپ checkout نمایش داده می‌شود (با کاما جدا کنید). مثال: 6,12', 'refah-beta' ); ?></p>
						</td></tr>
						<tr><th><?php esc_html_e( 'تسویه مهمان', 'refah-beta' ); ?></th><td><label><input type="checkbox" name="guest_checkout" value="yes" <?php checked( $s['guest_checkout'], 'yes' ); ?> /> <?php esc_html_e( 'مجاز', 'refah-beta' ); ?></label></td></tr>
						<tr><th><?php esc_html_e( 'محصولات مجاز (ID با کاما)', 'refah-beta' ); ?></th><td><input class="large-text" name="allowed_product_ids" value="<?php echo esc_attr( (string) $s['allowed_product_ids'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'محصولات ممنوع', 'refah-beta' ); ?></th><td><input class="large-text" name="restricted_product_ids" value="<?php echo esc_attr( (string) $s['restricted_product_ids'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'دسته‌های مجاز', 'refah-beta' ); ?></th><td><input class="large-text" name="allowed_category_ids" value="<?php echo esc_attr( (string) $s['allowed_category_ids'] ); ?>" /></td></tr>
						<tr><th><?php esc_html_e( 'ضریب تبدیل مبلغ فروشگاه', 'refah-beta' ); ?></th><td><input name="store_currency_factor" type="number" step="0.0001" value="<?php echo esc_attr( (string) $s['store_currency_factor'] ); ?>" /></td></tr>
					<?php endif; ?>
				</table>
				<p>
					<?php if ( $is_bank ) : ?>
						<button type="submit" class="button" name="rfb_apply_bank_profile" value="1"><?php esc_html_e( 'اعمال پروفایل استاندارد بانک', 'refah-beta' ); ?></button>
					<?php endif; ?>
					<button type="submit" class="button button-primary" name="rfb_save_settings" value="1"><?php esc_html_e( 'ذخیره', 'refah-beta' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	private static function save(): void {
		$encryption = ServiceContainer::instance()->encryption();
		$data       = array();

		$fields = array(
			'gateway_enabled', 'api_base_url', 'token_path', 'client_id', 'terminal_name',
			'token_request_format', 'api_auth_header_mode', 'installments_http_method', 'amount_unit',
			'gateway_title', 'gateway_description', 'min_amount', 'max_amount', 'default_installments', 'guest_checkout',
			'allowed_product_ids', 'restricted_product_ids', 'allowed_category_ids', 'restricted_category_ids', 'store_currency_factor',
			'allowed_installment_counts',
		);

		foreach ( $fields as $field ) {
			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}
			$value = wp_unslash( (string) $_POST[ $field ] );
			if ( in_array( $field, array( 'gateway_enabled', 'guest_checkout' ), true ) ) {
				$data[ $field ] = 'yes';
			} else {
				$data[ $field ] = sanitize_text_field( $value );
			}
		}

		if ( empty( $_POST['gateway_enabled'] ) ) {
			$data['gateway_enabled'] = 'no';
		}
		if ( empty( $_POST['guest_checkout'] ) ) {
			$data['guest_checkout'] = 'no';
		}

		if ( ! empty( $_POST['client_secret'] ) ) {
			$data['client_secret_enc'] = $encryption->encrypt( sanitize_text_field( wp_unslash( (string) $_POST['client_secret'] ) ) );
		}
		if ( ! empty( $_POST['api_key'] ) ) {
			$data['api_key_enc'] = $encryption->encrypt( sanitize_text_field( wp_unslash( (string) $_POST['api_key'] ) ) );
		}

		PluginSettings::update( $data );
	}
}