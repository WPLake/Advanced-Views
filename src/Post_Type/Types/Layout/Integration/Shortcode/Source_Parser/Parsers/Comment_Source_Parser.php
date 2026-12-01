<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Comment\Comment_Source;
use WP_Comment;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'comments' argument; there is no request context default.
 */
final class Comment_Source_Parser extends Source_Parser_Base {
	protected function get_argument_name(): string {
		return 'comments';
	}

	protected function validate_item( string $item ): ?int {
		$comment_id = intOrNull( $item ) ?? 0;
		$comment    = $comment_id > 0 ?
			get_comment( $comment_id ) :
			null;

		return $comment instanceof WP_Comment ?
			$comment_id :
			null;
	}

	protected function create_source( array $item_ids ): Layout_Source {
		return new Comment_Source( $item_ids );
	}

	protected function get_fallback_item_id(): ?int {
		return 0;
	}
}
