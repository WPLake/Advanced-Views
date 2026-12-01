<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Field\Field_Source;

/**
 * What a Layout displays: the validated item ids of one item type.
 */
interface Layout_Source {
	/**
	 * @return array<int>
	 */
	public function get_item_ids(): array;

	/**
	 * The item's source for the fields loading.
	 */
	public function get_field_source( int $item_id ): Field_Source;

	public function get_hash(): string;
}
