<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class True_False_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables();

		return Variable_Description::object()
			->description( __( 'Yes or no toggle.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables(): array {
		return array(
			Markup_Field::VALUE => Variable_Description::bool()
				->description( __( 'Whether the field is checked.', 'acf-views' ) ),
			True_False_Field::STATE => Variable_Description::string()
				->description( __( 'Either checked or unchecked.', 'acf-views' ) ),
		);
	}
}
