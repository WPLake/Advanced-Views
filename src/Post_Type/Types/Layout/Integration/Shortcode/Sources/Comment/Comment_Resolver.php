<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Comment;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Resolver_Base;
use WP_Comment;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * Validates the comment items and gives the context one.
 */
final class Comment_Resolver extends Resolver_Base {
	public static function validate_item( string $item ): ?int {
		$comment_id = intOrNull( $item ) ?? 0;
		$comment    = $comment_id > 0 ?
			get_comment( $comment_id ) :
			null;

		return $comment instanceof WP_Comment ?
			$comment_id :
			null;
	}

	public static function get_context_id(): int {
		return 0;
	}
}
