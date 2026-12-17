<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Comment;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Comment\Comment_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * The 'comments' argument; there is no request context default.
 */
final class Comment_Source_Parser implements Source_Type_Parser {
	const COMMENTS_ARG   = 'comments';
	const COMMENT_ID_ARG = 'comment-id';

	public static function get_supported_args(): array {
		return array(
			self::COMMENTS_ARG,
			self::COMMENT_ID_ARG,
		);
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$item_id = self::get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return new Comment_Source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$items    = List_Parser::get_list( $args, self::COMMENTS_ARG );
		$item_ids = Comment_Resolver::validate_items( $items );

		return new Comment_Source( $item_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_single_item_id( array $args ): ?int {
		$items = List_Parser::get_list( $args, array( self::COMMENTS_ARG, self::COMMENT_ID_ARG ) );
		$item  = stringOrNull( $items, 0 );

		return is_string( $item ) ?
			Comment_Resolver::validate_item( $item ) :
			null;
	}
}
