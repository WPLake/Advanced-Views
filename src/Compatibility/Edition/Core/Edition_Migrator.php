<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Migration_Locker;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;

/**
 * Runs the edition migrations once the edition changes (an inactive license counts as Lite).
 * It's checked on every request, after the version migration.
 */
final class Edition_Migrator extends Actor_Base implements Actor {
	/**
	 * @var Edition_Migration[]
	 */
	private array $edition_migrations;
	private Plugin $plugin;
	private Settings_Storage $settings_storage;

	public function __construct( Plugin $plugin, Settings_Storage $settings_storage ) {
		$this->plugin             = $plugin;
		$this->settings_storage   = $settings_storage;
		$this->edition_migrations = array();
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		// avoid requests with incomplete hooks cycle.
		return $route_detector->is_complete_cycle_request();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action(
			'wp_loaded',
			array(
				$this,
				'migrate_edition',
			),
			Version_Migrator::VERSION_COMPLETION_PRIORITY + 1
		);
	}

	/**
	 * @param Edition_Migration[] $edition_migrations
	 */
	public function add_edition_migrations( array $edition_migrations ): void {
		$this->edition_migrations = array_merge( $this->edition_migrations, $edition_migrations );
	}

	public function migrate_edition(): void {
		/**
		 * Checked against the loaded settings first, so ordinary requests don't pay for the lock and reload.
		 * A busy lock means a concurrent request is migrating, so it's left to that request or a later one.
		 */
		$is_lock_acquired = $this->is_edition_changed() &&
			Migration_Locker::acquire_lock();

		if ( $is_lock_acquired ) {
			$this->migrate_with_lock();
		}
	}

	protected function get_current_edition(): string {
		return $this->plugin->is_activated_pro() ?
			Settings_Storage::ACTIVATED_PRO_EDITION :
			Settings_Storage::LITE_EDITION;
	}

	protected function is_edition_changed(): bool {
		$adjusted_edition = $this->settings_storage->get_edition();
		$current_edition  = $this->get_current_edition();

		return $adjusted_edition !== $current_edition;
	}

	protected function migrate_with_lock(): void {
		try {
			// another request may have migrated since this one loaded the settings.
			$this->settings_storage->reload();

			if ( $this->is_edition_changed() ) {
				$this->migrate_as_lock_owner();
			}
		} finally {
			Migration_Locker::release_lock();
		}
	}

	protected function migrate_as_lock_owner(): void {
		$current_edition = $this->get_current_edition();

		$previous_edition = $this->settings_storage->get_edition();
		$is_known_change  = strlen( $previous_edition ) > 0;

		if ( $is_known_change ) {
			$this->run_edition_migrations( $current_edition );
		}

		$this->settings_storage->set_edition( $current_edition );
		$this->settings_storage->save();
	}

	protected function run_edition_migrations( string $edition ): void {
		foreach ( $this->edition_migrations as $edition_migration ) {
			self::run_edition_migration( $edition_migration, $edition );
		}
	}

	protected static function run_edition_migration( Edition_Migration $edition_migration, string $edition ): void {
		if ( Settings_Storage::ACTIVATED_PRO_EDITION === $edition ) {
			$edition_migration->migrate_lite_to_pro();
		} else {
			$edition_migration->migrate_pro_to_lite();
		}
	}
}
