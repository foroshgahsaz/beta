<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Database;

/**
 * Applies schema versions using WordPress dbDelta().
 */
final class Migration {

	public const OPTION_DB_VERSION = 'hrb_db_version';

	/**
	 * Ordered migrations: version => callable|null (null = schema only).
	 *
	 * @var array<string, callable|null>
	 */
	private static array $steps = array(
		'1.0.0' => null,
	);

	public static function run( string $target_version ): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$current = get_option( self::OPTION_DB_VERSION, '' );
		$charset = $wpdb->get_charset_collate();

		foreach ( self::ordered_steps() as $version => $callback ) {
			if ( '' !== $current && version_compare( $version, $current, '<=' ) ) {
				continue;
			}

			if ( version_compare( $version, $target_version, '>' ) ) {
				break;
			}

			self::apply_schema( $wpdb->prefix, $charset );

			if ( is_callable( $callback ) ) {
				$callback();
			}

			update_option( self::OPTION_DB_VERSION, $version, false );
			$current = $version;
		}

		if ( '' === $current || version_compare( $current, $target_version, '<' ) ) {
			self::apply_schema( $wpdb->prefix, $charset );
			update_option( self::OPTION_DB_VERSION, $target_version, false );
		}
	}

	/**
	 * @return array<string, callable|null>
	 */
	public static function ordered_steps(): array {
		$steps = self::$steps;
		uksort(
			$steps,
			static function ( string $a, string $b ): int {
				return version_compare( $a, $b );
			}
		);

		return $steps;
	}

	public static function apply_schema( string $prefix, string $charset_collate ): void {
		$definitions = Schema::get_definitions( $prefix, $charset_collate );

		foreach ( $definitions as $sql ) {
			dbDelta( $sql );
		}
	}

	/**
	 * @return list<string> Physical table names that exist.
	 */
	public static function existing_tables( string $prefix ): array {
		global $wpdb;

		$existing = array();

		foreach ( Schema::get_table_names( $prefix ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
			if ( $found === $table ) {
				$existing[] = $table;
			}
		}

		return $existing;
	}

	public static function is_complete( string $prefix ): bool {
		return count( self::existing_tables( $prefix ) ) === Schema::expected_table_count();
	}
}