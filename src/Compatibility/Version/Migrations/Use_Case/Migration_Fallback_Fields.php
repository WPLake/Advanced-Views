<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\File_System;

/**
 * Re-saves the items that still have old-format files (the fallback FS fields, e.g. script.js),
 * so their values move into the JSON and the files are removed.
 */
final class Migration_Fallback_Fields extends Migration_Base {
	private Cpt_Settings_Storage $cpt_settings_storage;

	public function __construct( Logger $logger, Cpt_Settings_Storage $cpt_settings_storage ) {
		parent::__construct( $logger );

		$this->cpt_settings_storage = $cpt_settings_storage;
	}

	public function migrate(): void {
		$this->migrate_items();
	}

	public function migrate_items(): void {
		$file_system = $this->cpt_settings_storage->get_file_system();

		$theme_store = $file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			foreach ( $this->get_all_with_fallback_fields() as $cpt_settings ) {
				$this->migrate_item( $file_system, $cpt_settings );
			}
		}
	}

	/**
	 * @return Cpt_Settings[] the loaded items only
	 */
	protected function get_all_with_fallback_fields(): array {
		$all_settings = $this->cpt_settings_storage->get_all();

		return array_filter(
			$all_settings,
			fn( Cpt_Settings $cpt_settings ) => $cpt_settings->isLoaded()
		);
	}

	/**
	 * The loaded settings already contain the file values (where the JSON misses them), and the save moves them
	 * into the JSON and removes the files.
	 */
	protected function migrate_item( File_System $file_system, Cpt_Settings $cpt_settings ): void {
		$short_unique_id      = $cpt_settings->get_unique_id( true );
		$fallback_field_names = $this->cpt_settings_storage->get_fs_fields()->get_fallback_field_names();
		$field_file_names     = array_keys( $fallback_field_names );
		$fallback_files       = $file_system->read_fields_from_fs( $short_unique_id, $field_file_names );
		$has_fallback_files   = count( $fallback_files ) > 0;

		if ( $has_fallback_files ) {
			$this->cpt_settings_storage->save( $cpt_settings );
		}
	}
}
