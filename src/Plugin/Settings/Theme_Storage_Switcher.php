<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

final class Theme_Storage_Switcher {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
	}

	/**
	 * @return bool false when the storage folder can't be created
	 */
	public function activate(): bool {
		$file_system        = $this->layouts_settings_storage->get_file_system();
		$target_base_folder = $file_system->get_target_base_folder();
		$is_folder_created  = false !== $file_system->get_wp_filesystem()->mkdir( $target_base_folder, 0755 );

		if ( $is_folder_created ) {
			// set, as the folder was just created.
			$this->layouts_settings_storage->get_file_system()->set_base_folder();
			$this->post_selections_settings_storage->get_file_system()->set_base_folder();

			$this->layouts_settings_storage->activate_file_system_storage();
			$this->post_selections_settings_storage->activate_file_system_storage();

			return true;
		}

		return false;
	}

	/**
	 * @return bool false when the storage folder can't be removed
	 */
	public function deactivate(): bool {
		$file_system            = $this->layouts_settings_storage->get_file_system();
		$theme_templates_folder = $file_system->get_base_folder();

		$this->layouts_settings_storage->deactivate_file_system_storage();
		$this->post_selections_settings_storage->deactivate_file_system_storage();

		return $file_system->get_wp_filesystem()->rmdir( $theme_templates_folder, true );
	}
}
