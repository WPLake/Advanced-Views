<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use WP_Comment;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'comments' argument; there is no request context default.
 */
final class Comment_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$first_id   = self::get_first_item( $attrs, 'comments' );
		$comment_id = $this->validate_id( $first_id ) ?? 0;

		return $this->load_item_source( $comment_id );
	}

	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$ids         = self::get_list( $attrs, 'comments' );
		$comment_ids = $this->validate_ids( $ids );

		$source = new Layout_Source();

		$source->comment_ids = $comment_ids;

		return $source;
	}

	public function load_item_source( int $item_id ): Layout_Source {
		$source = new Layout_Source();

		// todo meta-prefix must be decided by MetaAdapter
		$source->id          = 'comment_' . $item_id;
		$source->comment_ids = array( $item_id );

		return $source;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids( Layout_Source $source ): array {
		return $source->comment_ids;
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
