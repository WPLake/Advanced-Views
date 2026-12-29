<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Html;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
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
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE   => '',
			Html_Field::RAW_VALUE => '',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args      = static::get_default_variables( $field_value->get_context() );
		$raw_value = $field_value->get_value();

		$args[ Markup_Field::VALUE ] = $this->get_text_value( $field_value );
		// always provide the raw value alongside with the current,
		// e.g. in oEmbed case, it allows to get the url instead of the iframe's html.
		$args[ Html_Field::RAW_VALUE ] = $raw_value;

		return $args;
	}

	protected function get_text_value( Raw_Field_Value $field_value ): string {
		// by default use the formatted value, as we need html (e.g. for oembed) instead of the pure value.
		$value = $this->is_formatted_value_in_use ?
			$field_value->get_formatted_value() :
			$field_value->get_value();

		$text = string( $value );

		return $this->is_with_replace_new_line_to_br ?
			str_replace(
				"\n",
				'<br/>',
				$text
			) :
			$text;
	}
}
