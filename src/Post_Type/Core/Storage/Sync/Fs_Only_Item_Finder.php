<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;

defined( 'ABSPATH' ) || exit;

final class Fs_Only_Item_Finder {
	public static function is_fs_only_item( Cpt_Settings_Storage $storage, string $unique_id ): bool {
		$post_ids = $storage->get_item_index()
			->get_post_ids();

		$is_fs_only = key_exists( $unique_id, $post_ids ) &&
			0 === $post_ids[ $unique_id ];

		return $is_fs_only;
	}

	public function get_fs_only_items_count( Cpt_Settings_Storage $storage, string $search_value ): int {
		$unique_ids = $this->get_fs_only_unique_ids( $storage, $search_value );

		return count( $unique_ids );
	}

	/**
	 * @return Cpt_Settings[]
	 */
	public function get_fs_only_items(
		Cpt_Settings_Storage $storage,
		string $search_value,
		int $page_number,
		int $per_page
	): array {
		$unique_ids      = $this->get_fs_only_unique_ids( $storage, $search_value );
		$previous_pages  = max( 0, $page_number - 1 );
		$page_unique_ids = array_slice(
			$unique_ids,
			$previous_pages * $per_page,
			$per_page
		);

		return array_map(
			fn( string $unique_id ): Cpt_Settings => $storage->get( $unique_id ),
			$page_unique_ids
		);
	}

	/**
	 * @return string[]
	 */
	protected function get_fs_only_unique_ids( Cpt_Settings_Storage $storage, string $search_value ): array {
		$post_ids         = $storage->get_item_index()
			->get_post_ids();
		$fs_only_post_ids = array_filter(
			$post_ids,
			fn( int $post_id ): bool => 0 === $post_id
		);
		$unique_ids       = array_keys( $fs_only_post_ids );

		return array_filter(
			$unique_ids,
			fn( string $unique_id ): bool => self::is_title_matching( $storage, $unique_id, $search_value )
		);
	}

	protected static function is_title_matching( Cpt_Settings_Storage $storage, string $unique_id, string $search_value ): bool {
		$is_search_filled = strlen( $search_value ) > 0;

		if ( $is_search_filled ) {
			$cpt_data = $storage->get( $unique_id );
			$position = stripos( $cpt_data->title, $search_value );

			return is_int( $position );
		}

		return true;
	}
}
