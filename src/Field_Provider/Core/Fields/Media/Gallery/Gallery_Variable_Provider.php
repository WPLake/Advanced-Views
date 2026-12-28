<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Gallery_Variable_Provider implements Variable_Provider {
	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => array(),
		);

		$raw_value = $field_value->get_value();
		$value     = is_array( $raw_value ) ?
			$raw_value :
			array();

		foreach ( $value as $image ) {
			$field_value->set_value( $image );

			$args[ Markup_Field::VALUE ][] = $this->image_field->get_variable_provider()->get_template_variables( $field_value );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$image_variables = $this->image_field->get_variable_provider()->get_validation_template_variables( $field_value );

		return array(
			Markup_Field::VALUE => array( $image_variables ),
		);
	}
}
