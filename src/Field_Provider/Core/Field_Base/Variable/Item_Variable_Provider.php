<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;

defined( 'ABSPATH' ) || exit;

interface Item_Variable_Provider {
	/**
	 * The keys of a single entry of the 'value' list, with empty values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array;
}
