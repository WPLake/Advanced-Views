<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class True_False_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		return self::compose_state_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return self::compose_state_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function compose_state_variables( Raw_Field_Value $field_value ): array {
		$value      = $field_value->get_value();
		$is_checked = in_array(
			$value,
			array(
				1,
				'1',
				true,
			),
			true
		);

		return array(
			Markup_Field::VALUE => $is_checked,
			True_False_Field::STATE => $is_checked ?
				'checked' :
				'unchecked',
		);
	}
}
