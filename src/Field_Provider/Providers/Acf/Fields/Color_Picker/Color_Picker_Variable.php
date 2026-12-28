<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Color_Picker_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$return_format    = $field_value
			->get_context()
			->get_field_meta()
			->get_return_format();
		$is_string_format = 'string' === $return_format;
		$raw_value        = $field_value->get_value();
		$is_valid         = ( $is_string_format && is_string( $raw_value ) ) || is_array( $raw_value );

		$args = array(
			Markup_Field::VALUE => '',
			Color_Picker_Field::RED   => '',
			Color_Picker_Field::GREEN => '',
			Color_Picker_Field::BLUE  => '',
			Color_Picker_Field::ALPHA => '',
		);

		if ( $is_valid ) {
			$channels = arr( $raw_value );

			return $is_string_format ?
				self::merge_string_value( $args, $raw_value ) :
				self::merge_channel_values( $args, $channels );
		}

		return $args;
	}

	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => true,
			Color_Picker_Field::RED   => '1',
			Color_Picker_Field::GREEN => '1',
			Color_Picker_Field::BLUE  => '1',
			Color_Picker_Field::ALPHA => '1',
		);
	}

	/**
	 * @param array<string, mixed> $args
	 * @param mixed $value
	 *
	 * @return array<string, mixed>
	 */
	protected static function merge_string_value( array $args, $value ): array {
		$args[ Markup_Field::VALUE ] = $value;

		return $args;
	}

	/**
	 * @param array<string, mixed> $args
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<string, mixed>
	 */
	protected static function merge_channel_values( array $args, array $value ): array {
		$red = string( $value, Color_Picker_Field::RED );

		// value is just bool, as 'red' can be zero, but still be a value.
		$args[ Markup_Field::VALUE ] = (bool) $red;
		$args[ Color_Picker_Field::RED ]   = $red;
		$args[ Color_Picker_Field::GREEN ] = string( $value, Color_Picker_Field::GREEN );
		$args[ Color_Picker_Field::BLUE ]  = string( $value, Color_Picker_Field::BLUE );
		$args[ Color_Picker_Field::ALPHA ] = string( $value, Color_Picker_Field::ALPHA );

		return $args;
	}
}
