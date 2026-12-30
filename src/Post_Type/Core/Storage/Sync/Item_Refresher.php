<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Links_File;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

defined( 'ABSPATH' ) || exit;

final class Item_Refresher extends Loggable_Actor {
	private Links_File $links_file;

	public function __construct( Logger $logger, Links_File $links_file ) {
		parent::__construct( $logger );

		$this->links_file = $links_file;
	}

	public function delete_db_only_items( Cpt_Settings_Storage $storage ): void {
		$removed_items = $this->delete_db_only_posts( $storage );
		$removed_count = count( $removed_items );

		if ( $removed_count > 0 ) {
			$this->get_logger()
				->info( 'deleted db only items', $removed_items );
		}
	}

	public function rewrite_links_md_for_all_items( Cpt_Settings_Storage $storage ): void {
		$post_ids = $storage->get_item_index()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$cpt_data        = $storage->get( $unique_id );
			$short_unique_id = $cpt_data->get_unique_id( true );
			// bulkRefresh updates only environment sensitive items (like links.md).
			$file_name = $this->links_file->get_file_name();
			$content   = $this->links_file->get_file_content( $cpt_data );

			$storage->get_field_file_store()
				->write_fields_to_fs(
					$short_unique_id,
					$cpt_data->title,
					array( $file_name => $content )
				);
		}
	}

	/**
	 * @return array<string,int> uniqueId => postId of the removed items
	 */
	protected function delete_db_only_posts( Cpt_Settings_Storage $storage ): array {
		$removed_items = array();
		$post_ids      = $storage->get_item_index()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$is_db_only = $this->is_db_only_item( $storage, $unique_id );

			if ( $is_db_only ) {
				wp_delete_post( $post_id, true );
				$storage->get_item_index()
					->forget_post_id( $unique_id );

				$removed_items[ $unique_id ] = $post_id;
			}
		}

		return $removed_items;
	}

	protected function is_db_only_item( Cpt_Settings_Storage $storage, string $unique_id ): bool {
		$unique_id_parts = explode( '_', $unique_id );
		$short_unique_id = $unique_id_parts[1] ?? '';
		$item_folder     = $storage->get_item_folders()
			->get_item_folder_by_short_unique_id( $short_unique_id );

		return 0 === strlen( $item_folder );
	}
}
