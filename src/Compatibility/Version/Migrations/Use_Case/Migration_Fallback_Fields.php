<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;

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
		$theme_store = $this->cpt_settings_storage->get_theme_store();

		if ( $theme_store->is_active() ) {
			$all_settings = $this->get_all_with_fallback_fields();
			$file_store   = $this->cpt_settings_storage->get_field_file_store();

			foreach ( $all_settings as $cpt_settings ) {
				$this->migrate_item( $file_store, $cpt_settings );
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
	protected function migrate_item( Field_File_Store $file_store, Cpt_Settings $cpt_settings ): void {
		$has_fallback_files = $this->has_fallback_files( $file_store, $cpt_settings );

		if ( $has_fallback_files ) {
			$this->cpt_settings_storage->save( $cpt_settings );
		}
	}

	protected function has_fallback_files( Field_File_Store $file_store, Cpt_Settings $cpt_settings ): bool {
		$short_unique_id      = $cpt_settings->get_unique_id( true );
		$fallback_field_names = $this->cpt_settings_storage
			->get_fs_fields()
			->get_fallback_field_names();
		$field_file_names     = array_keys( $fallback_field_names );
		$fallback_files       = $file_store->read_fields_from_fs( $short_unique_id, $field_file_names );

		return count( $fallback_files ) > 0;
	}
}
