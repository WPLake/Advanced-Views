<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

class Icon_Picker_Variable_Provider implements Variable_Provider {
	private Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Icon_Picker_Field::TYPE  => '',
			Markup_Field::VALUE => '',
		);

		$value = $field_value->get_value();

		if ( false === is_array( $value ) ) {
			return $args;
		}

		$args[ Icon_Picker_Field::TYPE ] = string( $value, 'type' );

		switch ( $args[ Icon_Picker_Field::TYPE ] ) {
			case 'dashicons':
			case 'url':
				$args[ Markup_Field::VALUE ] = string( $value, 'value' );
				break;
			case 'media_library':
				$attachment_id = string( $value, 'value' );

				$field_value->set_value( $attachment_id );

				$image_variables = $this->image_field->get_variable_provider()->get_template_variables( $field_value );
				$args            = array_merge( $args, $image_variables );
				break;
		}

		return $args;
	}

	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Icon_Picker_Field::TYPE  => 'dashicons',
			Markup_Field::VALUE => 'dashicons-admin-generic',
		);
	}
}
