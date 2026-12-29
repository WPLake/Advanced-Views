<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Term;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Common\Layout_Source_Base;


/**
 * The items are the terms of the 'nav_menu' taxonomy.
 */
final class Menu_Source extends Layout_Source_Base {
	public function get_item_source( int $item_id ): Item_Source {
		return new Term_Item( $item_id );
	}
}
