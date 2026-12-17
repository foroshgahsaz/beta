<?php
/**
 * Checkout payment fields for Refah Beta.
 *
 * @package RefahBeta
 */

defined( 'ABSPATH' ) || exit;
?>
<div id="rfb-checkout" class="rfb-checkout" dir="rtl">
	<ol class="rfb-steps">
		<li class="is-active" data-step="1"><?php esc_html_e( 'کد ملی', 'refah-beta' ); ?></li>
		<li data-step="2"><?php esc_html_e( 'اعتبار', 'refah-beta' ); ?></li>
		<li data-step="3"><?php esc_html_e( 'اقساط', 'refah-beta' ); ?></li>
		<li data-step="4"><?php esc_html_e( 'OTP', 'refah-beta' ); ?></li>
		<li data-step="5"><?php esc_html_e( 'تأیید', 'refah-beta' ); ?></li>
	</ol>

	<p class="form-row">
		<label for="rfb_national_code"><?php esc_html_e( 'کد ملی', 'refah-beta' ); ?></label>
		<input type="text" id="rfb_national_code" name="rfb_national_code" maxlength="10" inputmode="numeric" autocomplete="off" />
	</p>

	<p class="rfb-credit-result" aria-live="polite"></p>

	<p class="form-row rfb-installments-row" style="display:none;">
		<label for="rfb_installments"><?php esc_html_e( 'تعداد اقساط', 'refah-beta' ); ?></label>
		<input type="number" id="rfb_installments" min="1" max="36" />
	</p>

	<p class="form-row rfb-month-row" style="display:none;">
		<label for="rfb_start_month"><?php esc_html_e( 'ماه شروع قسط', 'refah-beta' ); ?></label>
		<select id="rfb_start_month"></select>
	</p>

	<p class="rfb-actions" style="display:none;">
		<button type="button" class="button rfb-btn-inquiry"><?php esc_html_e( 'استعلام اعتبار', 'refah-beta' ); ?></button>
		<button type="button" class="button rfb-btn-otp" style="display:none;"><?php esc_html_e( 'دریافت رمز یکبارمصرف', 'refah-beta' ); ?></button>
	</p>

	<p class="form-row rfb-otp-row" style="display:none;">
		<label for="rfb_otp"><?php esc_html_e( 'رمز یکبارمصرف', 'refah-beta' ); ?></label>
		<input type="text" id="rfb_otp" maxlength="8" inputmode="numeric" autocomplete="one-time-code" />
		<span class="rfb-otp-timer"></span>
	</p>

	<p>
		<button type="button" class="button alt rfb-btn-consume" style="display:none;"><?php esc_html_e( 'تأیید و تکمیل پرداخت اعتباری', 'refah-beta' ); ?></button>
	</p>

	<p class="rfb-status" aria-live="polite"></p>
</div>