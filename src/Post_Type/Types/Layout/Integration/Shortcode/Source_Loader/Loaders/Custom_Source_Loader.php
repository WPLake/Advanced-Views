<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use WP_Comment;
use WP_Post;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Loads the single Source of a custom-data Layout from the legacy shortcode arguments (object-id, user-id...).
 */
final class Custom_Source_Loader extends Source_Loader_Base {
	private Shortcode_Gutenberg_Block $shortcode_block;

	public function __construct( Shortcode_Gutenberg_Block $shortcode_block ) {
		$this->shortcode_block = $shortcode_block;
	}

	public function load_single_source( array $attrs ): Layout_Source {
		$source = new Layout_Source();

		$source->id        = self::get_object_id( $attrs );
		$source->post_slug = string( $attrs, 'post-slug' );

		$user_argument = self::get_user_argument( $attrs );
		if ( null !== $user_argument ) {
			$source->user_ids = array( $user_argument );
		}

		$term_item_id = int( $attrs, 'term-id' );
		$menu_slug    = string( $attrs, 'menu-slug' );
		if ( 0 !== $term_item_id ) {
			$source->term_ids = array( $term_item_id );
		}
		if ( strlen( $menu_slug ) > 0 ) {
			$source->menu_slugs = array( $menu_slug );
		}

		$comment_item_id = int( $attrs, 'comment-id' );
		if ( 0 !== $comment_item_id ) {
			$source->comment_ids = array( $comment_item_id );
		}

		return $source;
	}

	public function validate_single_source( Layout_Source $source ): ?Layout_Source {
		$object_id = $this->resolve_object_id( string( $source->id ) );
		$post_slug = $source->post_slug;

		// an absent argument means the current user.
		$user_argument = $source->user_ids[0] ?? null;
		$user_id       = null !== $user_argument ?
			self::get_existing_user_id( $user_argument ) :
			get_current_user_id();

		$term_id = self::resolve_term_id( $source );

		$comment_id = self::get_existing_comment_id( $source->comment_ids[0] ?? 0 );

		$data_post_id = $this->get_data_post_id(
			$object_id,
			$user_id,
			$term_id,
			$comment_id,
			$post_slug
		);
		$is_resolved  = strlen( $data_post_id ) > 0;

		if ( $is_resolved ) {
			return self::create_source( $data_post_id, $user_id, $term_id, $comment_id );
		}

		return null;
	}

	public function load_multi_source( array $attrs ): Layout_Source {
		return new Layout_Source();
	}

	public function validate_multi_source( Layout_Source $source, Common_Arguments $common_arguments ): ?Layout_Source {
		return null;
	}

	public function load_item_source( int $item_id ): Layout_Source {
		$source = new Layout_Source();

		$source->id = (string) $item_id;

		return $source;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids( Layout_Source $source ): array {
		return array();
	}

	protected function resolve_object_id( string $object_id ): string {
		// enable the 'term' mode by default if we're on a taxonomy page, nothing was set,
		// and it doesn't happen inside the Gutenberg query loop.
		$is_default_term_mode = is_tax() &&
								0 === strlen( $object_id ) &&
								! $this->shortcode_block->is_context_post_set();

		return $is_default_term_mode ?
			'term' :
			$object_id;
	}

	protected function get_data_post_id(
		string $object_id,
		int $user_id,
		int $term_id,
		int $comment_id,
		string $post_slug
	): string {
		$special_ids = array(
			'options' => fn() => 'options',
			'$user$'  => fn() => sprintf( 'user_%d', $user_id ),
			'user'    => fn() => sprintf( 'user_%d', $user_id ),
			'$term$'  => fn() => sprintf( 'term_%d', $term_id ),
			'term'    => fn() => sprintf( 'term_%d', $term_id ),
			'comment' => fn() => sprintf( 'comment_%d', $comment_id ),
			'post'    => fn() => (string) self::get_post_by_slug( $post_slug ),
		);

		if ( key_exists( $object_id, $special_ids ) ) {
			return $special_ids[ $object_id ]();
		}

		// a numeric ID, or a page slug (e.g. MetaBox option pages).
		$item_id      = is_numeric( $object_id ) ?
			(int) $object_id :
			0;
		$is_present   = strlen( $object_id ) > 0;
		$is_page_slug = 0 === $item_id &&
						$is_present &&
						0 !== self::get_post_by_slug( $object_id );

		if ( $is_page_slug ) {
			// return, we don't need to make any extra checks.
			return $object_id;
		}

		// an invalid argument is not replaced with the context default, only an absent one is.
		$post_id = $is_present ?
			$this->validate_id( $item_id ) :
			$this->get_context_post_id();

		return is_int( $post_id ) ?
			(string) $post_id :
			'';
	}

	/**
	 * @param mixed $id A post ID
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
	 * The order: the query loop, the current loop (WordPress posts, WooCommerce products...), the queried page.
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

	protected static function resolve_term_id( Layout_Source $source ): int {
		$term_item_id = $source->term_ids[0] ?? null;
		$menu_slug    = $source->menu_slugs[0] ?? null;

		if ( null !== $term_item_id ) {
			return self::get_existing_term_id( $term_item_id );
		}

		return null !== $menu_slug ?
			self::get_menu_term_id( $menu_slug ) :
			self::get_queried_term_id();
	}

	/**
	 * @param array<string,mixed> $attrs
	 */
	protected static function get_object_id( array $attrs ): string {
		$object_id    = string( $attrs, 'object-id' );
		$options_page = self::get_first_item( $attrs, 'options-page' );
		$is_filled    = strlen( $options_page ) > 0;

		return $is_filled ?
			$options_page :
			$object_id;
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return int|null Null if the argument is missing, so the current user is used.
	 */
	protected static function get_user_argument( array $attrs ): ?int {
		return isset( $attrs['user-id'] ) ?
			int( $attrs, 'user-id' ) :
			null;
	}

	protected static function create_source( string $data_post_id, int $user_id, int $term_id, int $comment_id ): Layout_Source {
		$is_positive = static fn( int $id ): bool => $id > 0;

		$source = new Layout_Source();

		$source->id          = $data_post_id;
		$source->is_block    = false;
		$source->user_ids    = array_filter( array( $user_id ), $is_positive );
		$source->term_ids    = array_filter( array( $term_id ), $is_positive );
		$source->comment_ids = array_filter( array( $comment_id ), $is_positive );

		return $source;
	}

	protected static function get_existing_user_id( int $user_id ): int {
		$user = $user_id > 0 ?
			get_user_by( 'id', $user_id ) :
			null;

		return false !== $user ?
			$user_id :
			0;
	}

	protected static function get_existing_term_id( int $term_id ): int {
		$term = $term_id > 0 ?
			get_term( $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term_id :
			0;
	}

	protected static function get_existing_comment_id( int $comment_id ): int {
		$comment = $comment_id > 0 ?
			get_comment( $comment_id ) :
			null;

		return $comment instanceof WP_Comment ?
			$comment_id :
			0;
	}

	protected static function get_menu_term_id( string $menu_slug ): int {
		$menu_term = get_term_by( 'slug', $menu_slug, 'nav_menu' );

		return $menu_term instanceof WP_Term ?
			$menu_term->term_id :
			0;
	}

	protected static function get_queried_term_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}

	// get_page_by_path() requires post_type, but we don't know it, so use the direct query.
	protected static function get_post_by_slug( string $slug ): int {
		global $wpdb;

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
}
