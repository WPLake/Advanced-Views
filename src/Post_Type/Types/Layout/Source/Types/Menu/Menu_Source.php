<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Menu;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Field\Field_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Term\Term_Field_Source;


/**
 * The items are the terms of the 'nav_menu' taxonomy.
 */
final class Menu_Source extends Layout_Source_Base {
	public function get_field_source( int $item_id ): Field_Source {
		return new Term_Field_Source( $item_id );
	}
}
