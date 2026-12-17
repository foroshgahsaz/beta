<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

final class OrderStatuses {

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_statuses' ) );
		add_filter( 'wc_order_statuses', array( self::class, 'add_to_list' ) );
	}

	public static function register_statuses(): void {
		register_post_status(
			'wc-rfb-pending-credit',
			array(
				'label'                     => _x( 'در انتظار تکمیل اعتبار', 'Order status', 'refah-beta' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: count */
				'label_count'               => _n_noop(
					'در انتظار اعتبار <span class="count">(%s)</span>',
					'در انتظار اعتبار <span class="count">(%s)</span>',
					'refah-beta'
				),
			)
		);

		register_post_status(
			'wc-rfb-awaiting-bank',
			array(
				'label'                     => _x( 'در انتظار تأیید بانک', 'Order status', 'refah-beta' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: count */
				'label_count'               => _n_noop(
					'بانک <span class="count">(%s)</span>',
					'بانک <span class="count">(%s)</span>',
					'refah-beta'
				),
			)
		);
	}

	/**
	 * @param array<string, string> $statuses
	 * @return array<string, string>
	 */
	public static function add_to_list( array $statuses ): array {
		$statuses['wc-rfb-pending-credit'] = _x( 'در انتظار تکمیل اعتبار', 'Order status', 'refah-beta' );
		$statuses['wc-rfb-awaiting-bank']  = _x( 'در انتظار تأیید بانک', 'Order status', 'refah-beta' );

		return $statuses;
	}
}