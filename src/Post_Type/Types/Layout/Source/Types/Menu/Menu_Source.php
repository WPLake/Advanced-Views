<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Menu;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Term\Term_Item;


/**
 * The items are the terms of the 'nav_menu' taxonomy.
 */
final class Menu_Source extends Layout_Source_Base {
	public function get_item_source( int $item_id ): Item_Source {
		return new Term_Item( $item_id );
	}
}
