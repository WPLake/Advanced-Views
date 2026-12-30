<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Fs_Only_Item_Finder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;

final class Theme_Storage_Syncer {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Fs_Only_Item_Finder $fs_only_item_finder;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Fs_Only_Item_Finder $fs_only_item_finder
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->fs_only_item_finder              = $fs_only_item_finder;
	}

	/**
	 * Creates the DB posts for all the theme-only items (Layouts and Post Selections).
	 *
	 * @return int the amount of synced items
	 */
	public function sync_items(): int {
		$layouts_amount    = $this->sync_storage_items( $this->layouts_settings_storage );
		$selections_amount = $this->sync_storage_items( $this->post_selections_settings_storage );

		return $layouts_amount + $selections_amount;
	}

	protected function sync_storage_items( Cpt_Settings_Storage $cpt_settings_storage ): int {
		$cpt_settings_items = $this->fs_only_item_finder->get_fs_only_items(
			$cpt_settings_storage,
			'',
			1,
			PHP_INT_MAX
		);

		foreach ( $cpt_settings_items as $cpt_settings ) {
			$cpt_settings_storage->get_item_post_editor()
				->make_post_for_fs_only_item( $cpt_settings );
		}

		return count( $cpt_settings_items );
	}
}
