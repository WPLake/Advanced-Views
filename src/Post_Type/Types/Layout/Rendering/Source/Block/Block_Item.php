<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Block;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Post\Post_Item;

/**
 * A Layout rendered as a block: the post is the block's one, the user is the current one.
 */
final class Block_Item extends Post_Item {
	private int $user_id;

	public function __construct( int $post_id, int $user_id ) {
		parent::__construct( $post_id );

		$this->user_id = $user_id;
	}

	/**
	 * @return int 0 if nobody is logged in
	 */
	public function get_user_id(): int {
		return $this->user_id;
	}
}
