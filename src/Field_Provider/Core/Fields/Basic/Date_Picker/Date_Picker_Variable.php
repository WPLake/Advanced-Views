<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use DateTime;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Date_Picker_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE          => '',
			Date_Picker_Field::TIMESTAMP => 0,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = static::get_default_variables( $field_value->get_context() );

		$date_time = $field_value->convert_value_to_date_time();

		if ( $date_time instanceof DateTime ) {
			$date_variables = self::compose_date_variables( $field_value, $date_time );

			return array_merge( $args, $date_variables );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function compose_date_variables( Raw_Field_Value $field_value, DateTime $date_time ): array {
		$timestamp = $date_time->getTimestamp();
		$display_format = $field_value
			->get_context()
			->get_field_meta()
			->get_display_format();

		// date_i18n() unlike the '$date->format($displayFormat)' supports different languages.
		$date = date_i18n( $display_format, $timestamp );

		return array(
			Markup_Field::VALUE     => $date,
			Date_Picker_Field::TIMESTAMP => $timestamp,
		);
	}
}
