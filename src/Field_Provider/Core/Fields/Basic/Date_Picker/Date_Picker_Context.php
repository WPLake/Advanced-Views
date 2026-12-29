<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker;

use DateTime;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Date_Picker_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( __( 'Date chosen in a date picker.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables( Field_Context $field_context ): array {
		$display_format = $field_context->get_field_meta()
			->get_display_format();
		$now            = new DateTime();
		$example_date   = $now->format( $display_format );

		return array(
			Markup_Field::VALUE => Variable_Description::string()
				->example( $example_date )
				->description( __( 'Date in the display format of the field. Empty when there is no date.', 'acf-views' ) ),
			Date_Picker_Field::TIMESTAMP => Variable_Description::int()
				->example( $now->getTimestamp() )
				->description( __( 'Unix timestamp of the date, 0 when there is no date.', 'acf-views' ) ),
		);
	}
}
