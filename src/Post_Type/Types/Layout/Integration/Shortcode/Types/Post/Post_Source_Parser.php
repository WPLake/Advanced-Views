<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Query\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Query\Provider\Post_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Post\Post_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * The 'posts' and 'post-selections' arguments; a single-post Layout falls back to the request context post.
 */
final class Post_Source_Parser implements Source_Type_Parser {
	const POSTS_ARG           = 'posts';
	const POST_SELECTIONS_ARG = 'post-selections';
	const POST_SLUG_ARG       = 'post-slug';
	const LEGACY_POST_KEYWORD = 'post';

	private Shortcode_Gutenberg_Block $shortcode_block;
	private Post_Provider $post_provider;

	public function __construct(
		Shortcode_Gutenberg_Block $shortcode_block,
		Post_Provider $post_provider
	) {
		$this->shortcode_block = $shortcode_block;
		$this->post_provider   = $post_provider;
	}

	public static function get_supported_args(): array {
		return array(
			self::POSTS_ARG,
			self::POST_SELECTIONS_ARG,
			self::POST_SLUG_ARG,
		);
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$selection_ids = List_Parser::get_list( $args, self::POST_SELECTIONS_ARG );

		$has_selections = count( $selection_ids ) > 0;

		// the selections have the priority over the posts, and the first post of them is taken.
		if ( $has_selections ) {
			$post_ids       = $this->get_selection_post_ids( $selection_ids, $common_arguments );
			$first_post_ids = array_slice( $post_ids, 0, 1 );

			return new Post_Source( $first_post_ids );
		}

		$item_id = $this->get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return new Post_Source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$selection_ids = List_Parser::get_list( $args, self::POST_SELECTIONS_ARG );
		$posts         = List_Parser::get_list( $args, self::POSTS_ARG );

		$has_selections = count( $selection_ids ) > 0;
		$has_posts      = count( $posts ) > 0;

		// the selections have the priority over the posts.
		if ( $has_selections ) {
			$post_ids = $this->get_selection_post_ids( $selection_ids, $common_arguments );

			return new Post_Source( $post_ids );
		}

		if ( $has_posts ) {
			$post_ids = Post_Resolver::validate_items( $posts );

			return new Post_Source( $post_ids );
		}

		$post_ids = Post_Resolver::get_context_ids();

		return new Post_Source( $post_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function get_single_item_id( array $args ): ?int {
		$items = self::get_post_items( $args );
		$item  = stringOrNull( $items, 0 );

		// an invalid argument is not replaced with the context item, only an absent one is.
		return is_string( $item ) ?
			Post_Resolver::validate_item( $item ) :
			Post_Resolver::get_context_id( $this->shortcode_block );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return string[]
	 */
	protected static function get_post_items( array $args ): array {
		$items = List_Parser::get_list( $args, self::POSTS_ARG );

		$has_items = count( $items ) > 0;

		if ( $has_items ) {
			return $items;
		}

		return self::get_legacy_items( $args );
	}

	/**
	 * The deprecated 'post-slug' and numeric 'object-id' arguments.
	 *
	 * @param array<string,mixed> $args
	 *
	 * @return string[]
	 */
	protected static function get_legacy_items( array $args ): array {
		$raw_object_id = string( $args, 'object-id' );
		$object_id     = trim( $raw_object_id );

		if ( self::LEGACY_POST_KEYWORD === $object_id ) {
			return self::get_slug_items( $args );
		}

		return is_numeric( $object_id ) ?
			array( $object_id ) :
			array();
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return string[]
	 */
	protected static function get_slug_items( array $args ): array {
		$raw_slug = string( $args, self::POST_SLUG_ARG );
		$slug     = trim( $raw_slug );

		$is_filled = strlen( $slug ) > 0;

		return $is_filled ?
			array( (string) Post_Resolver::find_id_by_slug( $slug ) ) :
			array();
	}

	/**
	 * @param string[] $selection_ids
	 *
	 * @return int[]
	 */
	protected function get_selection_post_ids( array $selection_ids, Common_Arguments $common_arguments ): array {
		$queried_post_id = get_queried_object_id();

		$query_context = Query_Context::new_instance()
			->set_post_id( $queried_post_id )
			->set_custom_arguments( $common_arguments->custom_arguments );

		$post_ids = array();

		foreach ( $selection_ids as $selection_id ) {
			$selection_post_ids = $this->post_provider->get_posts( $selection_id, $query_context );
			$post_ids           = array_merge( $post_ids, $selection_post_ids );
		}

		return $post_ids;
	}
}
