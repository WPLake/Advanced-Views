<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Date_Picker_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => Variable_Description::string()
				->description( 'Date in the display format of the field. Empty when there is no date.' ),
			Date_Picker_Field::TIMESTAMP => Variable_Description::int()
				->description( 'Unix timestamp of the date, 0 when there is no date.' ),
		);
	}
}
