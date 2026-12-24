<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;

defined( 'ABSPATH' ) || exit;

abstract class Cpt_Settings_Storage extends Item_Management {
	/**
	 * Drops the loaded items and the cached item lists (post ids and folders), so the next get() reads them again
	 * (e.g. after the post type and folders renaming).
	 */
	abstract public function reset_cache(): self;

	/**
	 * @return array<string,string>
	 */
	public function get_item_names(): array {
		$list     = array();
		$post_ids = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$list[ $unique_id ] = $this->get_item_name( $unique_id, $post_id );
		}

		return $list;
	}

	public function activate_file_system_storage(): void {
		$post_ids    = $this->save_items_to_file_system();
		$posts_count = count( $post_ids );

		// an empty IN () clause is an SQL syntax error.
		if ( $posts_count > 0 ) {
			self::clear_post_contents( $post_ids );
		}

		$this->get_logger()
			->debug( 'activated theme storage' );
	}

	public function deactivate_file_system_storage(): void {
		// without the trashed items, as we don't have them in the FS.
		$post_ids = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$this->save_item_to_database( $unique_id, $post_id );
		}

		$this->get_logger()
			->debug( 'deactivated theme storage' );
	}

	public function delete_db_only_items(): void {
		$removed_items = $this->delete_db_only_posts();
		$removed_count = count( $removed_items );

		if ( $removed_count > 0 ) {
			$this->get_logger()
				->info( 'deleted db only items', $removed_items );
		}
	}

	public function rewrite_links_md_for_all_items(): void {
		$post_ids = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$cpt_data        = $this->get( $unique_id );
			$short_unique_id = $cpt_data->get_unique_id( true );
			// bulkRefresh updates only environment sensitive items (like links.md).
			$fs_field_values = $this->get_fs_fields()
				->get_fs_field_values( $cpt_data, true );

			$this->get_file_system()
				->write_fields_to_fs(
					$short_unique_id,
					$cpt_data->title,
					$fs_field_values
				);
		}
	}

	public function get_fs_only_items_count( string $search_value ): int {
		$unique_ids = $this->get_fs_only_unique_ids( $search_value );

		return count( $unique_ids );
	}

	/**
	 * @return Cpt_Settings[]
	 */
	public function get_fs_only_items( string $search_value, int $page_number, int $per_page ): array {
		$unique_ids      = $this->get_fs_only_unique_ids( $search_value );
		$previous_pages  = max( 0, $page_number - 1 );
		$page_unique_ids = array_slice(
			$unique_ids,
			$previous_pages * $per_page,
			$per_page
		);

		return array_map(
			fn( string $unique_id ): Cpt_Settings => $this->get( $unique_id ),
			$page_unique_ids
		);
	}

	public function is_fs_only_item( string $unique_id ): bool {
		$post_ids = $this->get_db_management()
			->get_post_ids();

		$is_fs_only = key_exists( $unique_id, $post_ids ) &&
			0 === $post_ids[ $unique_id ];

		return $is_fs_only;
	}

	public function delete_all_items(): void {
		$post_ids = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$cpt_data = $this->get( $unique_id );

			$this->delete_and_bypass_trash( $cpt_data );
		}
	}

	/**
	 * @return Cpt_Settings[]
	 */
	public function get_all(): array {
		$items    = array();
		$post_ids = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$items[ $unique_id ] = $this->get( $unique_id );
		}

		return $items;
	}

	protected function reset_item_lists(): void {
		$this->get_db_management()
			->reset_post_ids();
		$this->get_file_system()
			->reset_item_folders();
	}

	protected function get_item_name( string $unique_id, int $post_id ): string {
		// use get_the_title if post is available,
		// as it's better than parsing the whole json and create items for the title only.
		return 0 !== $post_id ?
			get_the_title( $post_id ) :
			$this->get( $unique_id )->title;
	}

	/**
	 * @return int[] post ids of the saved items
	 */
	protected function save_items_to_file_system(): array {
		$saved_post_ids = array();
		$post_ids       = $this->get_db_management()
			->get_post_ids();

		// do not include trashed items to the FS, they're DB only.
		foreach ( $post_ids as $unique_id => $post_id ) {
			// force loading from the DB (as FS option is enabled already).
			$cpt_data = $this->get( $unique_id, true );
			// save to the FS.
			$this->save( $cpt_data );

			// keep the post id for the batch update.
			$saved_post_ids[] = $cpt_data->get_post_id();
		}

		return $saved_post_ids;
	}

	protected function save_item_to_database( string $unique_id, int $post_id ): void {
		// never save the empty data over the DB item.
		if ( $this->is_readable_fs_item( $unique_id ) ) {
			$this->import_fs_item( $unique_id, $post_id );

			return;
		}

		$this->get_logger()
			->warning(
				'skipped importing the item, as it can\'t be read from the FS',
				array( 'unique_id' => $unique_id )
			);
	}

	protected function import_fs_item( string $unique_id, int $post_id ): void {
		$cpt_data = $this->get( $unique_id );

		// create posts for FS-only items (otherwise we'll lose them).
		if ( 0 === $post_id ) {
			$this->get_db_management()
				->make_post_for_fs_only_item( $cpt_data );
		}

		// force save to the DB, as FS option is active yet.
		$this->save( $cpt_data, true );
	}

	protected function is_readable_fs_item( string $unique_id ): bool {
		$item_id         = $this->get_item_by_unique_id( $unique_id );
		$fs_field_values = $this->get_file_system()
			->read_fields_from_fs( $item_id, array( Fs_Fields::DATA_JSON ) );

		$data_json  = self::get_fs_data_json( $fs_field_values );
		$data_count = count( $data_json );

		return $data_count > 0;
	}

	/**
	 * @return array<string,int> uniqueId => postId of the removed items
	 */
	protected function delete_db_only_posts(): array {
		$removed_items = array();
		$post_ids      = $this->get_db_management()
			->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$is_db_only = $this->is_db_only_item( $unique_id );

			if ( $is_db_only ) {
				wp_delete_post( $post_id, true );

				$removed_items[ $unique_id ] = $post_id;
			}
		}

		return $removed_items;
	}

	protected function is_db_only_item( string $unique_id ): bool {
		$unique_id_parts = explode( '_', $unique_id );
		$short_unique_id = $unique_id_parts[1] ?? '';
		$item_folder = $this->get_file_system()
			->get_item_folder_by_short_unique_id( $short_unique_id );

		return 0 === strlen( $item_folder );
	}

	/**
	 * @return string[]
	 */
	protected function get_fs_only_unique_ids( string $search_value ): array {
		$post_ids         = $this->get_db_management()
			->get_post_ids();
		$fs_only_post_ids = array_filter(
			$post_ids,
			fn( int $post_id ): bool => 0 === $post_id
		);
		$unique_ids       = array_keys( $fs_only_post_ids );

		return array_filter(
			$unique_ids,
			fn( string $unique_id ): bool => $this->is_title_matching( $unique_id, $search_value )
		);
	}

	protected function is_title_matching( string $unique_id, string $search_value ): bool {
		$is_search_filled = strlen( $search_value ) > 0;

		if ( $is_search_filled ) {
			$cpt_data = $this->get( $unique_id );
			$position = stripos( $cpt_data->title, $search_value );

			return is_int( $position );
		}

		return true;
	}

	/**
	 * @param int[] $post_ids
	 */
	protected static function clear_post_contents( array $post_ids ): void {
		global $wpdb;

		// wp doesn't support %s in the IN clause, so paste "hardy" (it's safe for integers).
		// no placeholders to bind here, so prepare() isn't applicable (it errors on a query with none).
		$post_ids_string = implode( ',', $post_ids );
		// phpcs:ignore
		$wpdb->query( "UPDATE {$wpdb->posts} SET post_content = '' WHERE ID IN ({$post_ids_string})" );

		foreach ( $post_ids as $post_id ) {
			clean_post_cache( $post_id );
		}
	}
}
