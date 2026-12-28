<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Html;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Html_Variable implements Field_Variable_Provider {
	private bool $is_formatted_value_in_use;
	private bool $is_with_replace_new_line_to_br;

	public function __construct( bool $is_formatted_value_in_use = true, bool $is_with_replace_new_line_to_br = false ) {
		$this->is_formatted_value_in_use = $is_formatted_value_in_use;
		$this->is_with_replace_new_line_to_br = $is_with_replace_new_line_to_br;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$twig_args = array(
			Markup_Field::VALUE   => '',
			Html_Field::RAW_VALUE => '',
		);

		$raw_value = $field_value->get_value();
		$value     = $this->get_text_value( $field_value );

		return array_merge(
			$twig_args,
			array(
				Markup_Field::VALUE   => $value,
				// always provide the raw value alongside with the current,
				// e.g. in oEmbed case, it allows to get the url instead of the iframe's html.
				Html_Field::RAW_VALUE => $raw_value,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE     => '1',
			Html_Field::RAW_VALUE => '1',
		);
	}

	protected function get_text_value( Raw_Field_Value $field_value ): string {
		// by default use the formatted value, as we need html (e.g. for oembed) instead of the pure value.
		$value = $this->is_formatted_value_in_use ?
			$field_value->get_formatted_value() :
			$field_value->get_value();

		$is_text = is_string( $value ) || is_numeric( $value );
		$value   = $is_text ?
			(string) $value :
			'';

		return $this->is_with_replace_new_line_to_br ?
			str_replace(
				"\n",
				'<br/>',
				$value
			) :
			$value;
	}
}
