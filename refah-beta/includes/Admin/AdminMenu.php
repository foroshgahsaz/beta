<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class AdminMenu {

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'add_menus' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	public static function add_menus(): void {
		$cap = Permissions::CAP_MANAGE;

		add_menu_page(
			__( 'رفاه بتا', 'refah-beta' ),
			__( 'رفاه بتا', 'refah-beta' ),
			$cap,
			'rfb-dashboard',
			array( Dashboard::class, 'render' ),
			'dashicons-money-alt',
			56
		);

		$pages = array(
			'rfb-dashboard'     => array( __( 'داشبورد', 'refah-beta' ), Dashboard::class ),
			'rfb-settings-bank' => array( __( 'اتصال بانک', 'refah-beta' ), SettingsPage::class ),
			'rfb-settings-sale' => array( __( 'فروش اعتباری', 'refah-beta' ), SettingsPage::class ),
			'rfb-sales'         => array( __( 'مدیریت فروش', 'refah-beta' ), SalesPage::class ),
			'rfb-installments'  => array( __( 'اقساط', 'refah-beta' ), InstallmentsPage::class ),
			'rfb-inquiries'     => array( __( 'استعلام مشتریان', 'refah-beta' ), CustomersPage::class ),
			'rfb-customers'     => array( __( 'مشتریان', 'refah-beta' ), CustomersPage::class ),
			'rfb-reports'       => array( __( 'گزارش‌ها', 'refah-beta' ), ReportsPage::class ),
			'rfb-api-logs'      => array( __( 'لاگ API', 'refah-beta' ), LogsPage::class ),
			'rfb-audit'         => array( __( 'تاریخچه ممیزی', 'refah-beta' ), AuditPage::class ),
			'rfb-tools'         => array( __( 'ابزارها', 'refah-beta' ), ToolsPage::class ),
		);

		foreach ( $pages as $slug => $meta ) {
			if ( 'rfb-dashboard' === $slug ) {
				continue;
			}
			add_submenu_page(
				'rfb-dashboard',
				$meta[0],
				$meta[0],
				$cap,
				$slug,
				array( $meta[1], 'render' )
			);
		}

		add_submenu_page(
			null,
			__( 'جزئیات فروش', 'refah-beta' ),
			__( 'جزئیات فروش', 'refah-beta' ),
			$cap,
			'rfb-sale-detail',
			array( SaleDetailPage::class, 'render' )
		);
	}

	public static function assets( string $hook ): void {
		if ( ! str_contains( $hook, 'rfb-' ) ) {
			return;
		}

		wp_enqueue_style( 'rfb-admin', RFB_PLUGIN_URL . 'assets/css/admin.css', array(), RFB_VERSION );
	}
}