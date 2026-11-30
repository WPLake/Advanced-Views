<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source;

defined( 'ABSPATH' ) || exit;


/**
 * Knows how the items of one item type live in a Layout_Source.
 */
interface Source_Mapper {
	public function load_item_source( int $item_id ): Layout_Source;

	/**
	 * @return int[]
	 */
	public function get_item_ids( Layout_Source $source ): array;
}
