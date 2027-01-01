<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Item_Transferrer;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;

final class Theme_Storage_Switcher {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Logger $logger;
	private Theme_Store $theme_store;
	private Item_Transferrer $item_transferrer;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Logger $logger,
		Theme_Store $theme_store,
		Item_Transferrer $item_transferrer
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->logger                           = $logger;
		$this->theme_store                      = $theme_store;
		$this->item_transferrer                 = $item_transferrer;
	}

	public function is_available(): bool {
		return $this->theme_store->is_available();
	}

	public function is_active(): bool {
		return $this->theme_store->is_active();
	}

	/**
	 * Drops the cached theme folder, so the next check reads the disk again.
	 */
	public function reset_folder_state(): void {
		$this->theme_store->reset_base_folder();
	}

	/**
	 * @return bool false when the storage folder can't be created
	 */
	public function activate(): bool {
		$is_folder_created = $this->create_base_folder();

		if ( $is_folder_created ) {
			// set, as the folder was just created.
			$this->theme_store->set_base_folder();
			$this->theme_store->copy_template_files();

			$this->item_transferrer->activate_file_system_storage( $this->layouts_settings_storage );
			$this->item_transferrer->activate_file_system_storage( $this->post_selections_settings_storage );

			return true;
		}

		return false;
	}

	/**
	 * Imports the items into the DB and removes the folder. For the manual disabling.
	 *
	 * @return bool false when the storage is off already, an item can't be read, or the folder can't be removed
	 */
	public function hard_deactivate(): bool {
		// removing the folder would lose the items which can't be imported.
		$is_blocked = $this->theme_store->is_active() && $this->has_unreadable_items();

		if ( ! $is_blocked ) {
			return $this->deactivate_storage(
				fn() => $this->theme_store->remove_base_folder()
			);
		}

		return false;
	}

	/**
	 * Imports the items into the DB and keeps the folder under another name. For the automatic disabling.
	 * The caller is responsible for locking.
	 *
	 * @return bool false when the storage is off already, or the folder can't be renamed
	 */
	public function soft_deactivate(): bool {
		$request_id = $this->logger->get_request_id();

		return $this->deactivate_storage(
			fn() => $this->theme_store->archive_base_folder( $request_id )
		);
	}

	protected function create_base_folder(): bool {
		$target_base_folder = $this->theme_store->get_target_base_folder();
		$wp_filesystem      = $this->theme_store->get_wp_filesystem();

		return false !== $wp_filesystem->mkdir( $target_base_folder, 0755 );
	}

	/**
	 * @return string[]
	 */
	protected function find_unreadable_unique_ids(): array {
		$layout_ids    = $this->item_transferrer->find_unreadable_unique_ids( $this->layouts_settings_storage );
		$selection_ids = $this->item_transferrer->find_unreadable_unique_ids( $this->post_selections_settings_storage );

		return array_merge( $layout_ids, $selection_ids );
	}

	protected function has_unreadable_items(): bool {
		$unique_ids = $this->find_unreadable_unique_ids();
		$has_items  = count( $unique_ids ) > 0;

		if ( $has_items ) {
			$this->logger->error(
				'Theme storage is kept active, as some items can\'t be read from the FS',
				array( 'unique_ids' => $unique_ids )
			);
		}

		return $has_items;
	}

	/**
	 * @param callable(): bool $dispose_folder
	 */
	protected function deactivate_storage( callable $dispose_folder ): bool {
		if ( $this->theme_store->is_active() ) {
			return $this->import_and_dispose( $dispose_folder );
		}

		return false;
	}

	/**
	 * @param callable(): bool $dispose_folder
	 */
	protected function import_and_dispose( callable $dispose_folder ): bool {
		$this->item_transferrer->deactivate_file_system_storage( $this->layouts_settings_storage );
		$this->item_transferrer->deactivate_file_system_storage( $this->post_selections_settings_storage );

		$is_disposed = $dispose_folder();

		$this->reset_storage_caches();

		return $is_disposed;
	}

	protected function reset_storage_caches(): void {
		$this->theme_store->reset_base_folder();

		$storages = array(
			$this->layouts_settings_storage,
			$this->post_selections_settings_storage,
		);

		foreach ( $storages as $storage ) {
			$storage->get_item_folders()
				->reset_item_folders();
			$storage->reset_cache();
		}
	}
}
