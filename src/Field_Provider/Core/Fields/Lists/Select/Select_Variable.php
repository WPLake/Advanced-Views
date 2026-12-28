<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Variable;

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
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$parent_variables = parent::get_validation_template_variables( $field_value );

		$choice_args      = array(
			Select_Field::CHOICES => array( 'option' => 'Option' ),
		);

		return array_merge( $parent_variables, $choice_args );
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

	/**
	 * @return array<string, mixed>
	 */
	protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array {
		return array(
			Select_Field::TITLE => 'Option',
			Markup_Field::VALUE => 'option',
		);
	}
}
