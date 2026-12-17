<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

final class PaymentStateManager {

	public const INITIALIZED             = 'initialized';
	public const ORDER_CREATED           = 'order_created';
	public const CREDIT_INQUIRY_PENDING  = 'credit_inquiry_pending';
	public const CREDIT_VERIFIED         = 'credit_verified';
	public const OTP_REQUESTED           = 'otp_requested';
	public const OTP_PENDING             = 'otp_pending';
	public const CONSUME_PENDING         = 'consume_pending';
	public const BANK_CONFIRMED          = 'bank_confirmed';
	public const BANK_REJECTED           = 'bank_rejected';
	public const UNKNOWN_RESULT          = 'unknown_result';
	public const RECONCILIATION_PENDING  = 'reconciliation_pending';
	public const RECONCILED_SUCCESS      = 'reconciled_success';
	public const RECONCILED_FAILURE      = 'reconciled_failure';
	public const CANCELLED               = 'cancelled';

	/** @var array<string, list<string>> */
	private const TRANSITIONS = array(
		self::INITIALIZED            => array( self::CREDIT_INQUIRY_PENDING, self::CANCELLED ),
		self::CREDIT_INQUIRY_PENDING => array( self::CREDIT_VERIFIED, self::BANK_REJECTED, self::CANCELLED ),
		self::CREDIT_VERIFIED        => array( self::OTP_REQUESTED, self::CANCELLED ),
		self::OTP_REQUESTED          => array( self::OTP_PENDING, self::BANK_REJECTED ),
		self::OTP_PENDING            => array( self::CONSUME_PENDING, self::OTP_REQUESTED, self::CANCELLED ),
		self::CONSUME_PENDING        => array( self::BANK_CONFIRMED, self::BANK_REJECTED, self::UNKNOWN_RESULT ),
		self::UNKNOWN_RESULT         => array( self::RECONCILIATION_PENDING, self::RECONCILED_SUCCESS, self::RECONCILED_FAILURE ),
		self::RECONCILIATION_PENDING => array( self::RECONCILED_SUCCESS, self::RECONCILED_FAILURE ),
		self::BANK_CONFIRMED         => array( self::ORDER_CREATED ),
	);

	public static function can_transition( string $from, string $to ): bool {
		return isset( self::TRANSITIONS[ $from ] ) && in_array( $to, self::TRANSITIONS[ $from ], true );
	}
}