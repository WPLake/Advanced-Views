<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\Field_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\System_Variable_Describer;

/**
 * Describes the template variables of a Layout that displays a single item.
 */
final class Single_Variable_Describer {
	private Field_Variable_Describer $field_variable_describer;

	public function __construct( Field_Variable_Describer $field_variable_describer ) {
		$this->field_variable_describer = $field_variable_describer;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_variables( Layout_Settings $layout_settings ): array {
		$system_variables = System_Variable_Describer::describe_system_variables( $layout_settings );
		$fields_variables = $this->field_variable_describer->describe_fields_variables( $layout_settings );

		return array_merge( $system_variables, $fields_variables );
	}
}
