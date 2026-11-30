<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;
use WP_Comment;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'comments' argument; there is no request context default.
 */
final class Comment_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$first_id   = self::get_first_item( $attrs, 'comments' );
		$comment_id = $this->validate_id( $first_id ) ?? 0;

		return Layout_Source::make_item( Layout_Settings::ITEM_TYPE_COMMENT, $comment_id );
	}

	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$ids         = self::get_list( $attrs, 'comments' );
		$comment_ids = $this->validate_ids( $ids );

		return Layout_Source::make_items( Layout_Settings::ITEM_TYPE_COMMENT, $comment_ids );
	}

	/**
	 * @param mixed $id
	 *
	 * @return int|null Null if the comment doesn't exist
	 */
	protected function validate_id( $id ): ?int {
		$comment_id = intOrNull( $id ) ?? 0;
		$comment    = $comment_id > 0 ?
			get_comment( $comment_id ) :
			null;

		return $comment instanceof WP_Comment ?
			$comment_id :
			null;
	}
}
