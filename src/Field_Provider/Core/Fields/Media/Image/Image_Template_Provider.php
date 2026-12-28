<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Field_Types\Image_Field_Type;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;

use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

class Image_Template_Provider implements Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory  = $markup_field_data->get_token_factory();
		$attributes_map = array(
			'src'      => Markup_Field::VALUE,
			'alt'      => Image_Variable_Provider::ALT,
			'srcset'   => Image_Variable_Provider::SRCSET,
			'sizes'    => Image_Variable_Provider::SIZES,
			'width'    => Image_Field_Type::WIDTH,
			'height'   => Image_Field_Type::HEIGHT,
			'loading'  => Image_Variable_Provider::LOADING,
			'decoding' => Image_Variable_Provider::DECODING,
		);

		$attributes = array(
			'class' => $this->get_field_class( 'image', $markup_field_data ),
		);

		foreach ( $attributes_map as $attribute_name => $item_key ) {
			$attributes[ $attribute_name ] = $token_factory
				->variable( $field_id )
				->add_item_path( $item_key );
		}

		$inner_attributes = $this->inner_attributes( $field_id, $markup_field_data );
		$image_attrs      = array_merge( $attributes, $inner_attributes );

		$image_tag = tag( 'img' )->attributes( $image_attrs );

		return array( $image_tag );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return $layout_settings->is_with_unnecessary_wrappers;
	}

	/**
	 * @return array<string,string|Variable_Token>
	 */
	protected function inner_attributes( string $field_id, Template_Field_Meta $markup_field_data ): array {
		return $markup_field_data->get_item_attributes( $field_id );
	}
}
