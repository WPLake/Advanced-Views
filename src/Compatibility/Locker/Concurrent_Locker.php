<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Locker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Expiring lock, so only one of the concurrent requests runs the migration.
 *
 * Works on the DB level (the unique option name), as the object cache can make the options API checks stale.
 * A lock that wasn't released by the end of its request expires shortly, so the migration is retried soon.
 */
final class Concurrent_Locker {
	const OPTION_NAME = Options_Storage::PREFIX . 'migration_lock';
	const TTL_SECONDS = 180;
	const RETRY_DELAY_SECONDS = 30;

	private Logger $logger;
	// null unless this instance holds the lock.
	private ?int $locked_at;

	public function __construct( Logger $logger ) {
		$this->logger    = $logger;
		$this->locked_at = null;
	}

	public function acquire_lock(): bool {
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
			$this->take_over_expired_lock( $now );

		if ( $is_acquired ) {
			$this->locked_at = $now;

			// covers fatal errors, and exit or redirect calls of other plugins.
			register_shutdown_function( array( $this, 'expire_abandoned_lock' ) );
		}

		return $is_acquired;
	}

	public function release_lock(): void {
		global $wpdb;

		$this->locked_at = null;

		// phpcs:ignore
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::OPTION_NAME ) );
	}

	/**
	 * True while a migration is running, or has failed and waits for a retry.
	 */
	public function is_locked(): bool {
		return $this->get_locked_at() > 0;
	}

	public function expire_abandoned_lock(): void {
		if ( null !== $this->locked_at ) {
			// backdated, so the common expiry check frees it after the delay.
			$retry_locked_at = time() - self::TTL_SECONDS + self::RETRY_DELAY_SECONDS;

			$this->replace_locked_at( $retry_locked_at, $this->locked_at );
			$this->locked_at = null;

			// without ABSPATH, to avoid disclosure during logs sharing.
			$last_error = array_map(
				fn( $value ) => str_replace( ABSPATH, '', (string) $value ),
				(array) error_get_last()
			);

			$this->logger->warning(
				'Version upgrade failed: the migration did not complete, it will be retried',
				array( 'last_error' => $last_error )
			);
		}
	}

	protected function take_over_expired_lock( int $now ): bool {
		$locked_at  = $this->get_locked_at();
		$is_expired = $now - $locked_at >= self::TTL_SECONDS;

		if ( $is_expired ) {
			return $this->replace_locked_at( $now, $locked_at );
		}

		return false;
	}

	protected function get_locked_at(): int {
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
	protected function replace_locked_at( int $now, int $locked_at ): bool {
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
