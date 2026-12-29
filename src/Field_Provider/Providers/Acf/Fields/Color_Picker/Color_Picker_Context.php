<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Color_Picker_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables();

		return Variable_Description::object()
			->description( __( 'Color chosen in a color picker.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables(): array {
		return array(
			Markup_Field::VALUE => Variable_Description::string()
				->description( __( 'CSS color. For the array return format, true when a color is set.', 'acf-views' ) ),
			Color_Picker_Field::RED => Variable_Description::string()
				->description( __( 'Red channel 0-255, array return format only.', 'acf-views' ) ),
			Color_Picker_Field::GREEN => Variable_Description::string()
				->description( __( 'Green channel 0-255, array return format only.', 'acf-views' ) ),
			Color_Picker_Field::BLUE => Variable_Description::string()
				->description( __( 'Blue channel 0-255, array return format only.', 'acf-views' ) ),
			Color_Picker_Field::ALPHA => Variable_Description::string()
				->description( __( 'Opacity 0-1, array return format only.', 'acf-views' ) ),
		);
	}
}
