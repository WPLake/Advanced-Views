<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

final class Theme_Storage_Syncer {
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
	 * Creates the DB posts for all the theme-only items (Layouts and Post Selections).
	 *
	 * @return int the amount of synced items
	 */
	public function sync_items(): int {
		$layouts_amount    = self::sync_storage_items( $this->layouts_settings_storage );
		$selections_amount = self::sync_storage_items( $this->post_selections_settings_storage );

		return $layouts_amount + $selections_amount;
	}

	protected static function sync_storage_items( Cpt_Settings_Storage $cpt_settings_storage ): int {
		$cpt_settings_items = $cpt_settings_storage->get_fs_only_items( '', 1, PHP_INT_MAX );

		foreach ( $cpt_settings_items as $cpt_settings ) {
			$cpt_settings_storage->get_db_management()->make_post_for_fs_only_item( $cpt_settings );
		}

		return count( $cpt_settings_items );
	}
}
