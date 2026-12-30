<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index;

use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

defined( 'ABSPATH' ) || exit;

final class Shortcode_Id_Resolver {
	private Item_Index $item_index;

	public function __construct(
		Item_Index $item_index
	) {
		$this->item_index = $item_index;
	}

	public function resolve_unique_id( string $id, string $post_type ): string {
		$post_ids = $this->item_index->get_post_ids();

		// A) already a full unique id (e.g. from the block editor, which stores/passes it as-is).
		// do not check trashedPostIds, as we don't allow to use trashed items in the shortcodes.
		if ( key_exists( $id, $post_ids ) ) {
			return $id;
		}

		// B) short unique id.
		$is_short_id = 13 === strlen( $id );

		if ( $is_short_id ) {
			return $this->get_unique_id_from_short_id( $id, $post_ids );
		}

		// C) digital post id (back compatibility).
		return self::get_post_name_from_post_id( $id, $post_type );
	}

	/**
	 * @param array<string,int> $post_ids
	 */
	protected function get_unique_id_from_short_id( string $short_id, array $post_ids ): string {
		$unique_id_prefix = $this->item_index->get_unique_id_prefix();
		$unique_id        = $unique_id_prefix . $short_id;

		return key_exists( $unique_id, $post_ids ) ?
			$unique_id :
			'';
	}

	protected static function get_post_name_from_post_id( string $id, string $post_type ): string {
		$post_id = int( $id );
		$post    = get_post( $post_id );

		$is_matching_post = $post instanceof WP_Post &&
			$post_type === $post->post_type &&
			'trash' !== $post->post_status;

		if ( $is_matching_post ) {
			return $post->post_name;
		}

		return '';
	}
}
