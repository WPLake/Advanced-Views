<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Expiring lock, so only one of the concurrent requests runs the migration.
 *
 * Works on the DB level (the unique option name), as the object cache can make the options API checks stale.
 */
final class Migration_Locker {
	const OPTION_NAME = Options_Storage::PREFIX . 'migration_lock';
	const TTL_SECONDS = 300;

	public static function acquire_lock(): bool {
		global $wpdb;

		$now = time();

		// phpcs:ignore
		$insert_query = $wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
			self::OPTION_NAME,
			(string) $now
		);

		// phpcs:ignore
		$inserted_rows = $wpdb->query( $insert_query );

		$is_acquired = 1 === $inserted_rows ||
			self::take_over_expired_lock( $now );

		return $is_acquired;
	}

	public static function release_lock(): void {
		global $wpdb;

		// phpcs:ignore
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::OPTION_NAME ) );
	}

	protected static function take_over_expired_lock( int $now ): bool {
		$locked_at  = self::get_locked_at();
		$is_expired = $now - $locked_at >= self::TTL_SECONDS;

		if ( $is_expired ) {
			return self::replace_locked_at( $now, $locked_at );
		}

		return false;
	}

	protected static function get_locked_at(): int {
		global $wpdb;

		// phpcs:ignore
		$select_query = $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::OPTION_NAME );

		// phpcs:ignore
		$locked_at = $wpdb->get_var( $select_query );

		return int( $locked_at );
	}

	/**
	 * The conditional update is atomic, so only one request wins the takeover.
	 */
	protected static function replace_locked_at( int $now, int $locked_at ): bool {
		global $wpdb;

		// phpcs:ignore
		$update_query = $wpdb->prepare(
			"UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value = %s",
			(string) $now,
			self::OPTION_NAME,
			(string) $locked_at
		);

		// phpcs:ignore
		$updated_rows = $wpdb->query( $update_query );

		return 1 === $updated_rows;
	}
}
