<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Post_Writer;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;

defined( 'ABSPATH' ) || exit;

final class Item_Transferrer extends Loggable_Actor {
	public function activate_file_system_storage( Cpt_Settings_Storage $storage ): void {
		$post_ids    = self::save_items_to_file_system( $storage );
		$posts_count = count( $post_ids );

		// an empty IN () clause is an SQL syntax error.
		if ( $posts_count > 0 ) {
			Post_Writer::clear_post_contents( $post_ids );
		}

		$this->get_logger()
			->debug( 'activated theme storage' );
	}

	public function deactivate_file_system_storage( Cpt_Settings_Storage $storage ): void {
		// without the trashed items, as we don't have them in the FS.
		$post_ids = $storage->get_item_index()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$this->save_item_to_database( $storage, $unique_id, $post_id );
		}

		$this->get_logger()
			->debug( 'deactivated theme storage' );
	}

	/**
	 * @return string[] unique ids of the items the deactivation would skip
	 */
	public function find_unreadable_unique_ids( Cpt_Settings_Storage $storage ): array {
		$unique_ids     = $storage->get_item_index()
			->get_unique_ids();
		$unreadable_ids = array_filter(
			$unique_ids,
			fn( string $unique_id ): bool => ! $storage->is_readable_fs_item( $unique_id )
		);

		return array_values( $unreadable_ids );
	}

	protected function save_item_to_database( Cpt_Settings_Storage $storage, string $unique_id, int $post_id ): void {
		// never save the empty data over the DB item.
		if ( $storage->is_readable_fs_item( $unique_id ) ) {
			self::import_fs_item( $storage, $unique_id, $post_id );

			return;
		}

		$this->get_logger()
			->warning(
				'skipped importing the item, as it can\'t be read from the FS',
				array( 'unique_id' => $unique_id )
			);
	}

	/**
	 * @return int[] post ids of the saved items
	 */
	protected static function save_items_to_file_system( Cpt_Settings_Storage $storage ): array {
		$saved_post_ids = array();
		$post_ids       = $storage->get_item_index()
			->get_post_ids();

		// do not include trashed items to the FS, they're DB only.
		foreach ( $post_ids as $unique_id => $post_id ) {
			// force loading from the DB (as FS option is enabled already).
			$cpt_data = $storage->get( $unique_id, true );
			// save to the FS.
			$is_saved = $storage->save( $cpt_data );

			// keep the post id for the batch update, which must not clear the only copy.
			if ( $is_saved ) {
				$saved_post_ids[] = $cpt_data->get_post_id();
			}
		}

		return $saved_post_ids;
	}

	protected static function import_fs_item( Cpt_Settings_Storage $storage, string $unique_id, int $post_id ): void {
		$cpt_data = $storage->get( $unique_id );

		// create posts for FS-only items (otherwise we'll lose them).
		if ( 0 === $post_id ) {
			$storage->get_item_post_editor()
				->make_post_for_fs_only_item( $cpt_data );
		}

		// force save to the DB, as FS option is active yet.
		$storage->save( $cpt_data, true );
	}
}
