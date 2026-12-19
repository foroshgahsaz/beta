<?php
/**
 * Checkout payment fields for Refah Beta (compact + modal).
 *
 * @package RefahBeta
 */

defined( 'ABSPATH' ) || exit;

use Refah\Beta\Config\PluginSettings;

$choices = PluginSettings::installment_choices();
$default = (int) PluginSettings::get( 'default_installments', 12 );
if ( ! in_array( $default, $choices, true ) && $choices ) {
	$default = $choices[0];
}
?>
<div id="rfb-checkout" class="rfb-checkout rfb-checkout--compact" dir="rtl" data-default-installments="<?php echo esc_attr( (string) $default ); ?>">
	<div class="rfb-gateway-card">
		<div class="rfb-gateway-card__icon" aria-hidden="true"></div>
		<div class="rfb-gateway-card__text">
			<strong><?php esc_html_e( 'پرداخت اعتباری رفاه بتا', 'refah-beta' ); ?></strong>
			<span><?php esc_html_e( 'با انتخاب این روش، فرایند استعلام و تأیید در پنجره امن انجام می‌شود.', 'refah-beta' ); ?></span>
		</div>
		<button type="button" class="rfb-btn rfb-btn--primary rfb-open-modal"><?php esc_html_e( 'شروع پرداخت اعتباری', 'refah-beta' ); ?></button>
	</div>
	<p class="rfb-checkout-status" aria-live="polite"></p>
</div>

<div id="rfb-modal" class="rfb-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="rfb-modal-title">
	<div class="rfb-modal__backdrop" tabindex="-1"></div>
	<div class="rfb-modal__panel">
		<header class="rfb-modal__head">
			<div class="rfb-modal__brand">
				<span class="rfb-modal__logo" aria-hidden="true"></span>
				<div>
					<h2 id="rfb-modal-title"><?php esc_html_e( 'رفاه بتا', 'refah-beta' ); ?></h2>
					<p class="rfb-modal__subtitle"><?php esc_html_e( 'پرداخت اعتباری بانک رفاه', 'refah-beta' ); ?></p>
				</div>
			</div>
			<button type="button" class="rfb-modal__close" aria-label="<?php esc_attr_e( 'بستن', 'refah-beta' ); ?>">&times;</button>
			<ul class="rfb-modal__steps">
				<li class="is-active" data-step="1"><?php esc_html_e( 'استعلام اعتبار', 'refah-beta' ); ?></li>
				<li data-step="2"><?php esc_html_e( 'تأیید و OTP', 'refah-beta' ); ?></li>
			</ul>
		</header>

		<div class="rfb-modal__body">
			<section class="rfb-step rfb-step--1" data-panel="1">
				<label class="rfb-field" for="rfb_national_code">
					<span><?php esc_html_e( 'کد ملی', 'refah-beta' ); ?></span>
					<input type="text" id="rfb_national_code" maxlength="10" inputmode="numeric" autocomplete="off" placeholder="<?php esc_attr_e( '۱۰ رقم', 'refah-beta' ); ?>" />
				</label>

				<label class="rfb-field" for="rfb_installments">
					<span><?php esc_html_e( 'تعداد اقساط', 'refah-beta' ); ?></span>
					<select id="rfb_installments">
						<?php foreach ( $choices as $choice ) : ?>
							<option value="<?php echo esc_attr( (string) $choice ); ?>" <?php selected( $default, $choice ); ?>>
								<?php
								echo esc_html( sprintf( '%d قسط', $choice ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>

				<label class="rfb-field rfb-field--month" for="rfb_start_month" style="display:none;">
					<span><?php esc_html_e( 'ماه شروع قسط', 'refah-beta' ); ?></span>
					<select id="rfb_start_month"></select>
				</label>

				<div class="rfb-inquiry-result" hidden aria-live="polite"></div>

				<div class="rfb-modal__actions">
					<button type="button" class="rfb-btn rfb-btn--primary rfb-btn-inquiry"><?php esc_html_e( 'استعلام اعتبار', 'refah-beta' ); ?></button>
					<button type="button" class="rfb-btn rfb-btn--accent rfb-btn-next" style="display:none;"><?php esc_html_e( 'ثبت سفارش و ادامه', 'refah-beta' ); ?></button>
				</div>
			</section>

			<section class="rfb-step rfb-step--2" data-panel="2" hidden>
				<p class="rfb-step-intro"><?php esc_html_e( 'رمز یکبارمصرف به موبایل ثبت‌شده در بانک ارسال می‌شود.', 'refah-beta' ); ?></p>
				<label class="rfb-field" for="rfb_otp">
					<span><?php esc_html_e( 'رمز یکبارمصرف', 'refah-beta' ); ?></span>
					<input type="text" id="rfb_otp" maxlength="8" inputmode="numeric" autocomplete="one-time-code" placeholder="——" />
				</label>
				<p class="rfb-otp-meta">
					<span class="rfb-otp-timer"></span>
					<button type="button" class="rfb-link rfb-btn-otp-resend" style="display:none;"><?php esc_html_e( 'ارسال مجدد', 'refah-beta' ); ?></button>
				</p>
				<div class="rfb-modal__actions">
					<button type="button" class="rfb-btn rfb-btn--ghost rfb-btn-back"><?php esc_html_e( 'بازگشت', 'refah-beta' ); ?></button>
					<button type="button" class="rfb-btn rfb-btn--primary rfb-btn-consume"><?php esc_html_e( 'تأیید و پایان خرید', 'refah-beta' ); ?></button>
				</div>
			</section>

			<p class="rfb-status" aria-live="polite"></p>
		</div>
	</div>
</div>