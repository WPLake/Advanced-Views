<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Plain;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Plain_Variable_Provider implements Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$twig_args = array(
			Markup_Field::VALUE => '',
		);

		$raw_value = $field_value->get_value();
		$is_text   = is_string( $raw_value ) || is_numeric( $raw_value );
		$value     = $is_text ?
			(string) $raw_value :
			'';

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
}
