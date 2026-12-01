<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The legacy 'object-id' argument: its value is used as the item type, the Post is used if nothing matches. Single only.
 */
final class Legacy_Source_Parser implements Source_Parser {
	private Instance_Container $container;
	private Shortcode_Gutenberg_Block $shortcode_block;

	public function __construct( Instance_Container $container, Shortcode_Gutenberg_Block $shortcode_block ) {
		$this->container       = $container;
		$this->shortcode_block = $shortcode_block;
	}

	public function parse_single_source( array $args ): ?Layout_Source {
		$object_id = $this->get_object_id( $args );

		$parsers = array(
			'options' => fn() => $this->parse_with( Options_Source_Parser::class, $args ),
			'user'    => fn() => $this->parse_user_source( $args ),
			'$user$'  => fn() => $this->parse_user_source( $args ),
			'term'    => fn() => $this->parse_term_source( $args ),
			'$term$'  => fn() => $this->parse_term_source( $args ),
			'comment' => fn() => $this->parse_comment_source( $args ),
			'post'    => fn() => $this->parse_post_by_slug_source( $args ),
		);

		if ( key_exists( $object_id, $parsers ) ) {
			return $parsers[ $object_id ]();
		}

		// a numeric ID, or nothing (the context post).
		$is_post_id = 0 === strlen( $object_id ) || is_numeric( $object_id );

		if ( $is_post_id ) {
			return $this->parse_with( Post_Source_Parser::class, array( 'posts' => $object_id ) );
		}

		// the rest is a page slug (e.g. MetaBox option pages).
		return $this->parse_with( Options_Source_Parser::class, $args );
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		return null;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function get_object_id( array $args ): string {
		$raw_options_page = string( $args, 'options-page' );
		$raw_object_id    = string( $args, 'object-id' );

		$options_page = trim( $raw_options_page );
		$object_id    = trim( $raw_object_id );

		$has_options_page = strlen( $options_page ) > 0;

		if ( $has_options_page ) {
			return $options_page;
		}

		// enable the 'term' mode by default if we're on a taxonomy page, nothing was set,
		// and it doesn't happen inside the Gutenberg query loop.
		$is_object_id_empty   = 0 === strlen( $object_id );
		$is_default_term_mode = is_tax() &&
								$is_object_id_empty &&
								! $this->shortcode_block->is_context_post_set();

		return $is_default_term_mode ?
			'term' :
			$object_id;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function parse_term_source( array $args ): ?Layout_Source {
		$has_term = isset( $args['term-id'] );
		$has_menu = isset( $args['menu-slug'] );

		$is_menu_only = ! $has_term && $has_menu;

		if ( $is_menu_only ) {
			$menu_args = self::rename_argument( $args, 'menu-slug', 'menus' );

			return $this->parse_with( Menu_Source_Parser::class, $menu_args );
		}

		$term_args = self::rename_argument( $args, 'term-id', 'terms' );

		return $this->parse_with( Term_Source_Parser::class, $term_args );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function parse_user_source( array $args ): ?Layout_Source {
		$user_args = self::rename_argument( $args, 'user-id', 'users' );

		return $this->parse_with( User_Source_Parser::class, $user_args );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function parse_comment_source( array $args ): ?Layout_Source {
		$comment_args = self::rename_argument( $args, 'comment-id', 'comments' );

		return $this->parse_with( Comment_Source_Parser::class, $comment_args );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function parse_post_by_slug_source( array $args ): ?Layout_Source {
		$raw_slug = string( $args, 'post-slug' );
		$slug     = trim( $raw_slug );

		$post_parser = $this->container->resolve( Post_Source_Parser::class );
		$post_id     = $post_parser->find_post_id_by_slug( $slug );

		return $this->parse_with( Post_Source_Parser::class, array( 'posts' => (string) $post_id ) );
	}

	/**
	 * @param class-string<Source_Parser> $parser_class
	 * @param array<string,mixed>         $args
	 */
	protected function parse_with( string $parser_class, array $args ): ?Layout_Source {
		$parser = $this->container->resolve( $parser_class );

		return $parser->parse_single_source( $args );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return array<string,mixed> Only the renamed argument, if it's set
	 */
	protected static function rename_argument( array $args, string $legacy_name, string $name ): array {
		return isset( $args[ $legacy_name ] ) ?
			array( $name => $args[ $legacy_name ] ) :
			array();
	}
}
