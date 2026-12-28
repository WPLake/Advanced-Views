<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Variable_Provider;

class Woo_Gallery_Variable_Provider extends Gallery_Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => array(),
		);

		$product = self::get_product( $field_value->get_value() );

		if ( is_object( $product ) ) {
			$image_ids = $product->get_gallery_image_ids();

			foreach ( $image_ids as $image_id ) {
				$field_value->set_value( $image_id );

				$args[ Markup_Field::VALUE ][] = $this->image_field->get_variable_provider()->get_template_variables( $field_value );
			}
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => array(),
		);

		$value   = array();
		$value[] = $this->image_field->get_variable_provider()->get_validation_template_variables( $field_value );

		$value_args = array(
			Markup_Field::VALUE => $value,
		);

		return array_merge( $args, $value_args );
	}
}
