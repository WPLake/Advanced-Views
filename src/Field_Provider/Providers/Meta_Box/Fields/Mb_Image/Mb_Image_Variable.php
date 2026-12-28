<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;

defined( 'ABSPATH' ) || exit;

final class Mb_Image_Variable implements Field_Variable_Provider {
	private Field_Variable_Provider $image_provider;

	public function __construct( Field_Variable_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value         = $field_value->get_value();
		$is_image_data = is_array( $value ) &&
			key_exists( 'ID', $value );

		if ( $is_image_data ) {
			$id = self::get_image_id( $value );

			$field_value->set_value( $id );
		}

		return $this->image_provider->get_template_variables( $field_value );
	}

	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return $this->image_provider->get_validation_template_variables( $field_value );
	}

	/**
	 * @param array<string|int, mixed> $image_data
	 *
	 * @return mixed
	 */
	protected static function get_image_id( array $image_data ) {
		return is_numeric( $image_data['ID'] ) ?
			$image_data['ID'] :
			0;
	}
}
