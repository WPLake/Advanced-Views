<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Variable;

final class Select_Variable extends List_Variable {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$parent_variables = parent::get_template_variables( $field_value );
		$choices          = $field_value
			->get_context()
			->get_field_meta()
			->get_choices();

		return array_merge(
			$parent_variables,
			array( Select_Field::CHOICES => $choices )
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array_merge(
			parent::get_default_variables( $field_context ),
			array( Select_Field::CHOICES => array() )
		);
	}

	/**
	 * @return array<string, string>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array {
		return array(
			Select_Field::TITLE => '',
			Markup_Field::VALUE => '',
		);
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$raw_value = $field_value->get_value();
		$value     = is_string( $raw_value ) ?
			$raw_value :
			'';
		$choices   = $field_value
			->get_context()
			->get_field_meta()
			->get_choices();

		return array(
			Select_Field::TITLE => $choices[ $value ] ?? '',
			Markup_Field::VALUE => $value,
		);
	}
}
