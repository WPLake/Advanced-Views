<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\User;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source_Base;


final class User_Source extends Layout_Source_Base {
	public function get_item_source( int $item_id ): Item_Source {
		return new User_Item( $item_id );
	}
}
