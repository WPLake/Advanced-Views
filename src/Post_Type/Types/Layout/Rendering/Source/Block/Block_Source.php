<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Block;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Common\Layout_Source_Base;


/**
 * A Layout rendered as a block: the post is the block's one, the user is the current one.
 */
final class Block_Source extends Layout_Source_Base {
	protected int $user_id;

	public function __construct( int $post_id, int $user_id ) {
		parent::__construct( array( $post_id ) );

		$this->user_id = $user_id;
	}

	public function get_item_source( int $item_id ): Item_Source {
		return new Block_Item( $item_id, $this->user_id );
	}
}
