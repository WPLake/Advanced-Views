<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Removes the given files from every item folder.
 */
final class Migration_Derived_File_Removal extends Migration_Base {
	private Cpt_Settings_Storage $cpt_settings_storage;
	/**
	 * @var string[]
	 */
	private array $file_names;

	/**
	 * @param string[] $file_names
	 */
	public function __construct( Logger $logger, Cpt_Settings_Storage $cpt_settings_storage, array $file_names ) {
		parent::__construct( $logger );

		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->file_names           = $file_names;
	}

	public function migrate(): void {
		$file_store   = $this->cpt_settings_storage->get_field_file_store();
		$item_folders = $this->cpt_settings_storage->get_item_folders()
			->get_item_folders();
		$item_ids     = array_keys( $item_folders );

		foreach ( $item_ids as $item_id ) {
			// PHP turns an all-digit key into an int.
			$short_unique_id = string( $item_id );

			$file_store->delete_fields_from_fs( $short_unique_id, $this->file_names );
		}
	}
}
