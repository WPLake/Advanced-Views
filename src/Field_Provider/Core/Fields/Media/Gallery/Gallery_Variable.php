<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Item_Variable_Provider;

class Gallery_Variable implements Field_Variable_Provider, Item_Variable_Provider {
	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => array(),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array {
		return Image_Variable::get_default_variables( $field_context );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$raw_value = $field_value->get_value();
		$image_ids = is_array( $raw_value ) ?
			$raw_value :
			array();

		$args = static::get_default_variables( $field_value->get_context() );

		$args[ Markup_Field::VALUE ] = $this->get_image_list_variables( $field_value, $image_ids );

		return $args;
	}

	/**
	 * @param mixed[] $images
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function get_image_list_variables( Raw_Field_Value $field_value, array $images ): array {
		$variables = array();

		foreach ( $images as $image ) {
			$field_value->set_value( $image );

			$variables[] = $this->image_field
				->get_variable_provider()
				->get_template_variables( $field_value );
		}

		return $variables;
	}
}
