<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Query\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Query\Provider\Post_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Post\Post_Source;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'posts' and 'post-selections' arguments; a single-post Layout falls back to the request context post.
 */
final class Post_Source_Parser extends Source_Parser_Base {
	private Shortcode_Gutenberg_Block $shortcode_block;
	private Post_Provider $post_provider;

	public function __construct( Shortcode_Gutenberg_Block $shortcode_block, Post_Provider $post_provider ) {
		$this->shortcode_block = $shortcode_block;
		$this->post_provider   = $post_provider;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$selection_ids = self::get_list( $args, 'post-selections' );
		$posts         = self::get_list( $args, 'posts' );

		// the selections have the priority over the posts.
		if ( count( $selection_ids ) > 0 ) {
			return new Post_Source( $this->get_selection_post_ids( $selection_ids, $common_arguments ) );
		}

		if ( count( $posts ) > 0 ) {
			return new Post_Source( $this->validate_items( $posts ) );
		}

		return new Post_Source( self::get_main_query_post_ids() );
	}

	/**
	 * @return int 0 if there is no such post
	 */
	public function find_post_id_by_slug( string $slug ): int {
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

	protected function get_argument_name(): string {
		return 'posts';
	}

	protected function validate_item( string $item ): ?int {
		$post_id = intOrNull( $item ) ?? 0;
		$post    = $post_id > 0 ?
			get_post( $post_id ) :
			null;

		return $post instanceof WP_Post ?
			$post_id :
			null;
	}

	protected function create_source( array $item_ids ): Layout_Source {
		return new Post_Source( $item_ids );
	}

	/**
	 * The order: the query loop, the current loop (WordPress posts, WooCommerce products...), the queried page.
	 */
	protected function get_fallback_item_id(): ?int {
		global $post;

		$query_loop_post_id = $this->shortcode_block->is_context_post_set() ?
			$this->shortcode_block->get_context_post_id() :
			0;

		$loop_post_id = $post->ID ?? 0;

		$queried_object  = get_queried_object();
		$queried_post_id = $queried_object instanceof WP_Post ?
			$queried_object->ID :
			0;

		$candidate_ids = array( $query_loop_post_id, $loop_post_id, $queried_post_id );
		$known_ids     = array_filter(
			$candidate_ids,
			static fn( int $id ): bool => $id > 0
		);
		$known_ids     = array_values( $known_ids );

		return $known_ids[0] ?? null;
	}

	/**
	 * @param string[] $selection_ids
	 *
	 * @return int[]
	 */
	protected function get_selection_post_ids( array $selection_ids, Common_Arguments $common_arguments ): array {
		$query_context = Query_Context::new_instance()
			->set_post_id( get_queried_object_id() )
			->set_custom_arguments( $common_arguments->custom_arguments );

		$post_ids = array();

		foreach ( $selection_ids as $selection_id ) {
			$selection_post_ids = $this->post_provider->get_posts( $selection_id, $query_context );
			$post_ids           = array_merge( $post_ids, $selection_post_ids );
		}

		return $post_ids;
	}

	/**
	 * @return int[]
	 */
	protected static function get_main_query_post_ids(): array {
		global $wp_query;

		$posts = $wp_query->posts ?? array();
		$ids   = array_map(
			fn( $post ): int => (int) $post->ID,
			$posts
		);

		return array_values( $ids );
	}
}
