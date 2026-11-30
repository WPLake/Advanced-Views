<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Argument_Exception;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Query\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Query\Provider\Post_Provider;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'posts' and 'post-selections' arguments; a single-post Layout falls back to the request context post.
 */
final class Post_Source_Loader extends Source_Loader_Base {
	private Shortcode_Gutenberg_Block $shortcode_block;
	private Post_Provider $post_provider;

	public function __construct( Shortcode_Gutenberg_Block $shortcode_block, Post_Provider $post_provider ) {
		$this->shortcode_block = $shortcode_block;
		$this->post_provider   = $post_provider;
	}

	public function load_single_source( array $attrs ): Layout_Source {
		$first_id   = self::get_first_item( $attrs, 'posts' );
		$is_present = strlen( $first_id ) > 0;

		// an invalid argument is not replaced with the context post, only an absent one is.
		$post_id = $is_present ?
			$this->validate_id( $first_id ) :
			$this->get_context_post_id();

		if ( is_int( $post_id ) ) {
			return Layout_Source::make_item( Layout_Settings::ITEM_TYPE_POST, $post_id );
		}

		// translators: %s is an argument name.
		$error_template = __( '%s argument contains the wrong value', 'acf-views' );
		$error_message  = sprintf( $error_template, 'posts' );

		throw new Argument_Exception( $error_message );
	}

	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$selection_ids = self::get_list( $attrs, 'post-selections' );
		$posts         = self::get_list( $attrs, 'posts' );

		$has_selections = count( $selection_ids ) > 0;
		$has_posts      = count( $posts ) > 0;
		$is_allowed     = ! $has_selections || ! $has_posts;

		if ( $is_allowed ) {
			$post_ids = $this->get_multi_post_ids( $selection_ids, $posts, $common_arguments );

			return Layout_Source::make_items( Layout_Settings::ITEM_TYPE_POST, $post_ids );
		}

		$error_message = __( "'posts' and 'post-selections' arguments can't be used together", 'acf-views' );

		throw new Argument_Exception( $error_message );
	}

	/**
	 * @param string[] $selection_ids
	 * @param string[] $posts
	 *
	 * @return int[]
	 */
	protected function get_multi_post_ids( array $selection_ids, array $posts, Common_Arguments $common_arguments ): array {
		$has_selections = count( $selection_ids ) > 0;
		$has_posts      = count( $posts ) > 0;

		if ( $has_selections ) {
			return $this->get_selection_post_ids( $selection_ids, $common_arguments );
		}

		if ( $has_posts ) {
			return $this->validate_ids( $posts );
		}

		return self::get_main_query_post_ids();
	}

	/**
	 * @param string[] $selection_ids
	 *
	 * @return int[]
	 */
	protected function get_selection_post_ids( array $selection_ids, Common_Arguments $common_arguments ): array {
		$query_context = Query_Context::new_instance()
			->set_post_id( $common_arguments->queried_object_id )
			->set_custom_arguments( $common_arguments->custom_arguments );

		$post_ids = array();

		foreach ( $selection_ids as $selection_id ) {
			$selection_post_ids = $this->post_provider->get_posts( $selection_id, $query_context );
			$post_ids           = array_merge( $post_ids, $selection_post_ids );
		}

		return $post_ids;
	}

	/**
	 * The order: the query loop, the current loop (WordPress posts, WooCommerce products...), the queried page.
	 *
	 * @return int|null Null if there is no context post
	 */
	protected function get_context_post_id(): ?int {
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
	 * @param mixed $id
	 *
	 * @return int|null Null if the post doesn't exist
	 */
	protected function validate_id( $id ): ?int {
		$post_id = intOrNull( $id ) ?? 0;
		$post    = $post_id > 0 ?
			get_post( $post_id ) :
			null;

		return $post instanceof WP_Post ?
			$post_id :
			null;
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
