<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The legacy 'object-id' argument: its value is used as the item type, the Post is used if nothing matches. Single only.
 */
final class Custom_Source_Parser implements Source_Parser {
	private Shortcode_Gutenberg_Block $shortcode_block;
	private Post_Source_Parser $post_source_parser;
	private User_Source_Parser $user_source_parser;
	private Term_Source_Parser $term_source_parser;
	private Comment_Source_Parser $comment_source_parser;
	private Menu_Source_Parser $menu_source_parser;
	private Options_Source_Parser $options_source_parser;

	public function __construct(
		Shortcode_Gutenberg_Block $shortcode_block,
		Post_Source_Parser $post_source_parser,
		User_Source_Parser $user_source_parser,
		Term_Source_Parser $term_source_parser,
		Comment_Source_Parser $comment_source_parser,
		Menu_Source_Parser $menu_source_parser,
		Options_Source_Parser $options_source_parser
	) {
		$this->shortcode_block       = $shortcode_block;
		$this->post_source_parser    = $post_source_parser;
		$this->user_source_parser    = $user_source_parser;
		$this->term_source_parser    = $term_source_parser;
		$this->comment_source_parser = $comment_source_parser;
		$this->menu_source_parser    = $menu_source_parser;
		$this->options_source_parser = $options_source_parser;
	}

	public function parse_single_source( array $args ): ?Layout_Source {
		$object_id = $this->get_object_id( $args );

		$parsers = array(
			'options' => fn() => $this->options_source_parser->parse_single_source( $args ),
			'user'    => fn() => $this->user_source_parser->parse_single_source( self::rename_argument( $args, 'user-id', 'users' ) ),
			'$user$'  => fn() => $this->user_source_parser->parse_single_source( self::rename_argument( $args, 'user-id', 'users' ) ),
			'term'    => fn() => $this->parse_term_source( $args ),
			'$term$'  => fn() => $this->parse_term_source( $args ),
			'comment' => fn() => $this->comment_source_parser->parse_single_source( self::rename_argument( $args, 'comment-id', 'comments' ) ),
			'post'    => fn() => $this->parse_post_by_slug_source( $args ),
		);

		if ( key_exists( $object_id, $parsers ) ) {
			return $parsers[ $object_id ]();
		}

		// a numeric ID, or nothing (the context post).
		if ( '' === $object_id || is_numeric( $object_id ) ) {
			return $this->post_source_parser->parse_single_source( array( 'posts' => $object_id ) );
		}

		// the rest is a page slug (e.g. MetaBox option pages).
		return $this->options_source_parser->parse_single_source( $args );
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		return null;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function get_object_id( array $args ): string {
		$options_page = trim( string( $args, 'options-page' ) );
		$object_id    = trim( string( $args, 'object-id' ) );

		if ( strlen( $options_page ) > 0 ) {
			return $options_page;
		}

		// enable the 'term' mode by default if we're on a taxonomy page, nothing was set,
		// and it doesn't happen inside the Gutenberg query loop.
		$is_default_term_mode = is_tax() &&
								'' === $object_id &&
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

		if ( ! $has_term && $has_menu ) {
			return $this->menu_source_parser->parse_single_source( self::rename_argument( $args, 'menu-slug', 'menus' ) );
		}

		return $this->term_source_parser->parse_single_source( self::rename_argument( $args, 'term-id', 'terms' ) );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function parse_post_by_slug_source( array $args ): ?Layout_Source {
		$post_id = $this->post_source_parser->find_post_id_by_slug( trim( string( $args, 'post-slug' ) ) );

		return $this->post_source_parser->parse_single_source( array( 'posts' => (string) $post_id ) );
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
