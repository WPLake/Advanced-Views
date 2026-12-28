<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Variable;

final class Woo_Gallery_Variable extends Gallery_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => array(),
		);

		$value   = $field_value->get_value();
		$product = self::get_product( $value );

		if ( is_object( $product ) ) {
			$image_ids = $product->get_gallery_image_ids();

			$args[ Markup_Field::VALUE ] = $this->get_image_list_variables( $field_value, $image_ids );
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
		$value[] = $this->image_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );

		$value_args = array(
			Markup_Field::VALUE => $value,
		);

		return array_merge( $args, $value_args );
	}
}
