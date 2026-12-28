<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Plain;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Plain_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$twig_args = array(
			Markup_Field::VALUE => '',
		);

		$value = self::get_text_value( $field_value );

		return array_merge(
			$twig_args,
			array(
				Markup_Field::VALUE => $value,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => '1',
		);
	}

	protected static function get_text_value( Raw_Field_Value $field_value ): string {
		$raw_value = $field_value->get_value();
		$is_text   = is_string( $raw_value ) || is_numeric( $raw_value );

		return $is_text ?
			(string) $raw_value :
			'';
	}
}
