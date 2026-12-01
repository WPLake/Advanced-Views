<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Field;

defined( 'ABSPATH' ) || exit;

/**
 * The source of one item, which the fields are loaded from.
 */
interface Field_Source {
	/**
	 * @return int|string The page slug for the options, otherwise the numeric id
	 */
	public function get_item_id();

	/**
	 * The id in the meta format of the data vendors: '123', 'term_5', 'user_3', 'comment_7', 'options'.
	 */
	public function get_meta_item_id(): string;
}
