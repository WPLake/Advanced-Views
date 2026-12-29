<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;

defined( 'ABSPATH' ) || exit;

interface Field_Variable_Provider {
	/**
	 * The keys of get_template_variables(), with empty values.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array;
}
