<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Color_Picker_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => Variable_Description::string()
				->description( 'CSS color. For the array return format, true when a color is set.' ),
			Color_Picker_Field::RED => Variable_Description::string()
				->description( 'Red channel 0-255, array return format only.' ),
			Color_Picker_Field::GREEN => Variable_Description::string()
				->description( 'Green channel 0-255, array return format only.' ),
			Color_Picker_Field::BLUE => Variable_Description::string()
				->description( 'Blue channel 0-255, array return format only.' ),
			Color_Picker_Field::ALPHA => Variable_Description::string()
				->description( 'Opacity 0-1, array return format only.' ),
		);
	}
}
