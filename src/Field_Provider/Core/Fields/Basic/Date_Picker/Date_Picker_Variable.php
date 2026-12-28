<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker;

defined( 'ABSPATH' ) || exit;

use DateTime;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Date_Picker_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE     => '',
			Date_Picker_Field::TIMESTAMP => 0,
		);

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
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$display_format = $field_value
			->get_context()
			->get_field_meta()
			->get_display_format();
		$now            = new DateTime();

		return array(
			Markup_Field::VALUE     => $now->format( $display_format ),
			Date_Picker_Field::TIMESTAMP => $now->getTimestamp(),
		);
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
