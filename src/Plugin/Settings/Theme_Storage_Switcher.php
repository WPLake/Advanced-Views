<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

final class Theme_Storage_Switcher {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Settings_Storage $settings_storage;
	private Logger $logger;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Settings_Storage $settings_storage,
		Logger $logger
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->settings_storage                 = $settings_storage;
		$this->logger                           = $logger;
	}

	public function is_available(): bool {
		return $this->layouts_settings_storage->get_file_system()
			->is_available();
	}

	/**
	 * @return bool false when the storage folder can't be created
	 */
	public function activate(): bool {
		$file_system        = $this->layouts_settings_storage->get_file_system();
		$target_base_folder = $file_system->get_target_base_folder();
		$wp_filesystem      = $file_system->get_wp_filesystem();
		$is_folder_created  = false !== $wp_filesystem->mkdir( $target_base_folder, 0755 );

		if ( $is_folder_created ) {
			// set, as the folder was just created.
			$file_system->set_base_folder();
			$this->post_selections_settings_storage->get_file_system()
				->set_base_folder();

			$this->layouts_settings_storage->activate_file_system_storage();
			$this->post_selections_settings_storage->activate_file_system_storage();

			$this->save_usage( true );

			return true;
		}

		return false;
	}

	/**
	 * Imports the items into the DB and removes the folder. For the manual disabling.
	 *
	 * @return bool false when the storage is off already, or the folder can't be removed
	 */
	public function hard_deactivate(): bool {
		$file_system = $this->layouts_settings_storage->get_file_system();

		return $this->deactivate_storage(
			fn() => $file_system->remove_base_folder()
		);
	}

	/**
	 * Imports the items into the DB and keeps the folder under another name. For the automatic disabling.
	 * The caller is responsible for locking.
	 *
	 * @return bool false when the storage is off already, or the folder can't be renamed
	 */
	public function soft_deactivate(): bool {
		$file_system = $this->layouts_settings_storage->get_file_system();
		$request_id  = $this->logger->get_request_id();

		return $this->deactivate_storage(
			fn() => $file_system->archive_base_folder( $request_id )
		);
	}

	/**
	 * @param callable(): bool $dispose_folder
	 */
	protected function deactivate_storage( callable $dispose_folder ): bool {
		$is_active = $this->layouts_settings_storage->get_file_system()
			->is_active();

		if ( $is_active ) {
			return $this->import_and_dispose( $dispose_folder );
		}

		return false;
	}

	/**
	 * @param callable(): bool $dispose_folder
	 */
	protected function import_and_dispose( callable $dispose_folder ): bool {
		$this->layouts_settings_storage->deactivate_file_system_storage();
		$this->post_selections_settings_storage->deactivate_file_system_storage();

		$is_disposed = $dispose_folder();

		$this->reset_storage_caches();

		if ( $is_disposed ) {
			$this->save_usage( false );
		}

		return $is_disposed;
	}

	protected function reset_storage_caches(): void {
		$storages = array(
			$this->layouts_settings_storage,
			$this->post_selections_settings_storage,
		);

		foreach ( $storages as $storage ) {
			$storage->get_file_system()
				->reset_base_folder();
			$storage->reset_cache();
		}
	}

	protected function save_usage( bool $is_used ): void {
		$this->settings_storage->set_is_theme_storage_used( $is_used );
		$this->settings_storage->save();
	}
}
