<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class True_False_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE     => false,
			True_False_Field::STATE => '',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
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

		$args = static::get_default_variables( $field_value->get_context() );

		$args[ Markup_Field::VALUE ]     = $is_checked;
		$args[ True_False_Field::STATE ] = $is_checked ?
			'checked' :
			'unchecked';

		return $args;
	}
}
