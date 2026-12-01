<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Post;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Resolver_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * Validates the post items, finds them by slug and gives the context one.
 */
final class Post_Resolver extends Resolver_Base {
	public static function validate_item( string $item ): ?int {
		$post_id = intOrNull( $item ) ?? 0;
		$post    = $post_id > 0 ?
			get_post( $post_id ) :
			null;

		return $post instanceof WP_Post ?
			$post_id :
			null;
	}

	/**
	 * The order: the query loop, the current loop (WordPress posts, WooCommerce products...), the queried page.
	 */
	public static function get_context_id( Shortcode_Gutenberg_Block $shortcode_block ): ?int {
		$query_loop_post_id = self::get_query_loop_post_id( $shortcode_block );
		$loop_post_id       = self::get_loop_post_id();
		$queried_post_id    = self::get_queried_post_id();

		$candidate_ids = array(
			$query_loop_post_id,
			$loop_post_id,
			$queried_post_id,
		);

		return self::get_first_known_id( $candidate_ids );
	}

	/**
	 * The posts of the main query.
	 *
	 * @return int[]
	 */
	public static function get_context_ids(): array {
		global $wp_query;

		$posts = $wp_query->posts ?? array();
		$ids   = array_map(
			fn( $post ): int => (int) $post->ID,
			$posts
		);

		return array_values( $ids );
	}

	/**
	 * @return int 0 if there is no such post
	 */
	public static function find_id_by_slug( string $slug ): int {
		global $wpdb;

		// get_page_by_path() requires post_type, but we don't know it, so use the direct query.
		$query = $wpdb->prepare(
			"SELECT * FROM $wpdb->posts WHERE post_name = %s",
			$slug
		);
		// phpcs:ignore
		$post = $wpdb->get_row( $query );

		$is_valid_post = is_object( $post ) &&
						property_exists( $post, 'ID' ) &&
						is_numeric( $post->ID );

		return $is_valid_post ?
			(int) $post->ID :
			0;
	}

	protected static function get_query_loop_post_id( Shortcode_Gutenberg_Block $shortcode_block ): int {
		return $shortcode_block->is_context_post_set() ?
			$shortcode_block->get_context_post_id() :
			0;
	}

	protected static function get_loop_post_id(): int {
		global $post;

		return $post->ID ?? 0;
	}

	protected static function get_queried_post_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Post ?
			$queried_object->ID :
			0;
	}

	/**
	 * @param int[] $ids
	 */
	protected static function get_first_known_id( array $ids ): ?int {
		$known_ids = array_filter(
			$ids,
			static fn( int $id ): bool => $id > 0
		);
		$known_ids = array_values( $known_ids );

		return $known_ids[0] ?? null;
	}
}
