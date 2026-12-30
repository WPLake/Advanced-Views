<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;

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
		$file_system  = $this->cpt_settings_storage->get_file_system();
		$item_folders = $file_system->get_item_folders();
		$item_ids     = array_keys( $item_folders );

		foreach ( $item_ids as $item_id ) {
			$file_system->delete_fields_from_fs( (string) $item_id, $this->file_names );
		}
	}
}
