<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Stock_Status;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Woo_Stock_Status_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = array(
			Markup_Field::VALUE => $field_settings->default_value,
		);

		$value   = $field_value->get_value();
		$product = self::get_product( $value );

		if ( is_object( $product ) ) {
			$args[ Markup_Field::VALUE ] = $product->get_stock_status();
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => 'in_stock',
		);
	}
}
