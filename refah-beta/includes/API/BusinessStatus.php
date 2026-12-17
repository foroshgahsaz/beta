<?php

declare(strict_types=1);

namespace Refah\Beta\API;

final class BusinessStatus {

	public const SUCCESS = 200;

	/**
	 * Persian messages keyed by status code (general reference; endpoint tables in PDF are authoritative).
	 *
	 * @var array<int, string>
	 */
	private const MESSAGES = array(
		4403 => 'کلید API نامعتبر است.',
		4404 => 'دسترسی محدود است.',
		4406 => 'درخواست تکراری است.',
		4440 => 'اطلاعات ورودی معتبر نیست.',
		4441 => 'مبلغ یا تعداد اقساط نامعتبر است.',
		4442 => 'عنوان فروش نامعتبر است.',
		4443 => 'کد ملی نامعتبر است.',
		4444 => 'رمز یکبارمصرف قبلاً ارسال شده است. لطفاً کمی صبر کنید.',
		4445 => 'تاریخ برداشت معتبر نیست.',
		4446 => 'رمز یکبارمصرف اشتباه است.',
		4447 => 'سال/ماه گزارش معتبر نیست.',
		4450 => 'مشتری مجوز استعلام و کسر اقساط را امضا نکرده است.',
		4451 => 'پروفایل مشتری تکمیل نشده است.',
		4452 => 'اعتبارسنجی مشتری انجام نشده یا نیاز به تجدید دارد.',
		4453 => 'مشتری اعتبار ندارد.',
		4455 => 'مشتری واجد شرایط این طرح نیست.',
		4460 => 'شناسه فروش نامعتبر است.',
		4461 => 'مبلغ درخواستی بیش از اعتبار است.',
		4462 => 'مدت اقساط بیش از حد مجاز است.',
		4463 => 'بیش از ۸ خرید در ماه برای این مشتری مجاز نیست.',
		4464 => 'به دلیل پردازش اقساط امکان حذف فروش نیست.',
		4466 => 'به دلیل پردازش قسط امکان ویرایش نیست.',
		4468 => 'شناسه قسط نامعتبر است.',
		4470 => 'پذیرنده مجاز به استفاده از API نیست.',
		4471 => 'پذیرنده یافت نشد.',
		4473 => 'پذیرنده غیرفعال است.',
		4474 => 'پذیرنده مجاز به این عملیات نیست.',
		4476 => 'کارمزد پذیرنده تعریف نشده است.',
		4775 => 'پذیرنده تفاهم‌نامه فعال ندارد.',
	);

	public static function is_success( ?int $status ): bool {
		return self::SUCCESS === $status;
	}

	public static function message( ?int $status, ?string $bank_message = null ): string {
		if ( null !== $bank_message && '' !== $bank_message ) {
			return wp_strip_all_tags( $bank_message );
		}

		if ( null === $status ) {
			return __( 'خطای نامشخص بانک.', 'refah-beta' );
		}

		return self::MESSAGES[ $status ] ?? sprintf(
			/* translators: %d: bank status code */
			__( 'خطای بانک با کد %d', 'refah-beta' ),
			$status
		);
	}
}