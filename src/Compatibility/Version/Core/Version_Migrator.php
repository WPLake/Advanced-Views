<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Locker\Concurrent_Locker;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Cache_Flusher;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Version_Migrator extends Actor_Base implements Actor, Cpt_Settings_Migrator {
	// explicit, so the order doesn't depend on the order of the add_action calls.
	const VERSION_COMPLETION_PRIORITY = 10;

	private Plugin_Meta $plugin_meta;
	private Settings_Storage $settings;
	/**
	 * @var array<string,Version_Migration> version => migrationInstance
	 */
	private array $version_migrations;
	private Logger $logger;
	private Upgrade_Notice $upgrade_notice;
	private Cache_Flusher $cache_flusher;
	private Concurrent_Locker $locker;
	private Theme_Store $theme_store;

	public function __construct(
		Plugin_Meta $plugin_meta,
		Settings_Storage $settings,
		Logger $logger,
		Upgrade_Notice $upgrade_notice,
		Cache_Flusher $cache_flusher,
		Concurrent_Locker $locker,
		Theme_Store $theme_store
	) {
		$this->plugin_meta    = $plugin_meta;
		$this->settings       = $settings;
		$this->logger         = $logger;
		$this->upgrade_notice = $upgrade_notice;
		$this->cache_flusher  = $cache_flusher;
		$this->locker         = $locker;
		$this->theme_store    = $theme_store;

		$this->version_migrations = array();
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		// avoid requests with incomplete hooks cycle.
		return $route_detector->is_complete_cycle_request();
	}

	public static function is_version_lower( string $version, string $target_version ): bool {
		$current_numbers = self::get_version_triple( $version );
		$target_numbers  = self::get_version_triple( $target_version );
		$is_comparable   = is_array( $current_numbers ) &&
			is_array( $target_numbers );

		return $is_comparable &&
			self::is_triple_lower( $current_numbers, $target_numbers );
	}

	public static function is_valid_version( string $version ): bool {
		return 1 === preg_match( '/^\d+\.\d+\.\d+$/', $version );
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// don't use 'upgrader_process_complete' hook, as user can update the plugin manually by FTP.
		if ( $this->is_migration_needed() ) {
			$this->add_migration_hooks();
		}
	}

	/**
	 * @param Version_Migration[] $version_migrations
	 */
	public function add_version_migrations( array $version_migrations ): void {
		foreach ( $version_migrations as $version_migration ) {
			$version = $version_migration::introduced_version();

			$this->version_migrations[ $version ] = $version_migration;
		}
	}

	public function migrate_cpt_settings( Cpt_Settings $cpt_settings ): void {
		$previous_version = $cpt_settings->plugin_version;
		// we don't need it for instances outside of Git repository.
		$cpt_settings->plugin_version = '';

		$version_migrations = $this->get_version_migrations( $previous_version );

		foreach ( $version_migrations as $version_migration ) {
			$version_migration->migrate_cpt_settings( $cpt_settings );
		}
	}

	public function migrate_from_previous_version(): void {
		if ( $this->locker->acquire_lock() ) {
			$this->migrate_with_lock();

			return;
		}

		// a concurrent request is migrating already, it'll also save the new version.
		$this->logger->info( 'Version upgrade is skipped, another request holds the migration lock' );
	}

	public function complete_version_migration(): void {
		$this->cache_flusher->flush_caches();
		$this->theme_store->copy_template_files();

		$this->update_db_plugin_version();

		$this->locker->release_lock();

		$this->logger->info( 'Version upgrade is complete' );
	}

	public function migrate_from_version( string $from_version ): void {
		$version_migrations = $this->get_version_migrations( $from_version );
		$upgrade_context    = $this->get_upgrade_context( $from_version, $version_migrations );

		$this->logger->info( 'Performing version upgrade', $upgrade_context );

		foreach ( $version_migrations as $version_migration ) {
			$migration_name = self::get_migration_name( $version_migration );
			$case_context   = array( 'migration' => $migration_name );

			$this->logger->info( 'Running version migration case', $case_context );

			$version_migration->migrate();
		}

		$this->upgrade_notice->setup_upgrade_notice( $version_migrations );
	}

	/**
	 * The DB version is unset until the plugin activation hook is called, which happens later than wp_loaded.
	 */
	protected function is_migration_needed(): bool {
		$db_version   = $this->settings->get_version();
		$code_version = $this->plugin_meta->get_version();

		$is_db_version_set   = strlen( $db_version ) > 0;
		$is_migration_needed = $is_db_version_set &&
			$db_version !== $code_version;

		return $is_migration_needed;
	}

	protected function migrate_with_lock(): void {
		// another request may have migrated since this one loaded the settings.
		$this->settings->reload();

		if ( $this->is_migration_needed() ) {
			$this->migrate_as_lock_owner();
		} else {
			$this->locker->release_lock();
		}
	}

	protected function migrate_as_lock_owner(): void {
		/**
		 * Hooked here, so only the lock owner completes the upgrade.
		 *
		 * Running lately, inside the "wp_loaded" hook ensures all migration hooks are called.
		 * Plus, we ensure that migration wasn't interrupted by some redirect or another request-breaker:
		 * otherwise, we don't save the new version and will have another migration.
		 */
		self::add_action(
			'wp_loaded',
			array(
				$this,
				'complete_version_migration',
			),
			self::VERSION_COMPLETION_PRIORITY
		);

		// all versions since 1.6.0 have a DB version record.
		$previous_version = $this->settings->get_version();

		$this->migrate_from_version( $previous_version );
	}

	/**
	 * @param Version_Migration[] $version_migrations
	 *
	 * @return array<string,mixed>
	 */
	protected function get_upgrade_context( string $from_version, array $version_migrations ): array {
		$migration_names = self::get_migration_names( $version_migrations );
		$current_version = $this->plugin_meta->get_version();

		return array(
			'previous_version' => $from_version,
			'current_version'  => $current_version,
			'migrations'       => $migration_names,
		);
	}

	protected function update_db_plugin_version(): void {
		$current_version = $this->plugin_meta->get_version();

		$this->settings->set_version( $current_version );
		$this->settings->save();
	}

	protected function add_migration_hooks(): void {
		// only at this hook can be sure that other plugin's functions are available.
		self::add_action(
			'plugins_loaded',
			array(
				$this,
				'migrate_from_previous_version',
			),
			// with the priority higher than in the Data_Vendors.
			Field_Provider_Cluster::PLUGINS_LOADED_HOOK_PRIORITY + 1
		);
	}

	/**
	 * @return Version_Migration[]
	 */
	protected function get_version_migrations( string $from_version ): array {
		$target_migrations = array_filter(
			$this->version_migrations,
			fn( Version_Migration $version_migration ) =>
			self::is_version_lower( $from_version, $version_migration::introduced_version() )
		);

		// ASC sort.
		usort(
			$target_migrations,
			fn( Version_Migration $first, Version_Migration $second ) =>
				$first->get_order() <=> $second->get_order()
		);

		return $target_migrations;
	}

	/**
	 * @return int[]|null null for an invalid version
	 */
	protected static function get_version_triple( string $version ): ?array {
		$is_valid = self::is_valid_version( $version );
		$numbers  = $is_valid ?
			self::get_version_numbers( $version ) :
			array();

		$numbers_count = count( $numbers );

		// check for IDE.
		return 3 === $numbers_count ?
			$numbers :
			null;
	}

	/**
	 * @return int[]
	 */
	protected static function get_version_numbers( string $version ): array {
		$parts = explode( '.', $version );

		return array_map(
			fn( string $part ) => int( $part ),
			$parts
		);
	}

	/**
	 * @param int[] $current_numbers
	 * @param int[] $target_numbers
	 */
	protected static function is_triple_lower( array $current_numbers, array $target_numbers ): bool {
		// major.
		if ( $current_numbers[0] > $target_numbers[0] ) {
			return false;
		} elseif ( $current_numbers[0] < $target_numbers[0] ) {
			return true;
		}

		// minor.
		if ( $current_numbers[1] > $target_numbers[1] ) {
			return false;
		} elseif ( $current_numbers[1] < $target_numbers[1] ) {
			return true;
		}

		// patch.
		return $current_numbers[2] < $target_numbers[2];
	}

	protected static function get_migration_name( Migration $migration ): string {
		$full_class_name  = get_class( $migration );
		$class_name_parts = explode( '\\', $full_class_name );

		return end( $class_name_parts );
	}

	/**
	 * @param Version_Migration[] $version_migrations
	 *
	 * @return string[]
	 */
	protected static function get_migration_names( array $version_migrations ): array {
		return array_map(
			fn( Version_Migration $version_migration ) => self::get_migration_name( $version_migration ),
			$version_migrations
		);
	}
}
