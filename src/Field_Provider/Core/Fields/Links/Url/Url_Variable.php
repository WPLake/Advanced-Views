<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Url;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;

final class Url_Variable extends Link_Variable {
	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_args = self::get_url_args( $field_value );

		$field_value->set_value( $field_args );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @return array<string, string>
	 */
	protected static function get_url_args( Raw_Field_Value $field_value ): array {
		$raw_value = $field_value->get_value();
		$value     = is_string( $raw_value ) ?
			$raw_value :
			'';
		$is_filled = strlen( $value ) > 0;

		if ( $is_filled ) {
			$field_settings = $field_value
				->get_context()
				->get_field_settings();

			return array(
				Url_Field::URL   => $value,
				Url_Field::TITLE => $field_settings->get_label_translation(),
			);
		}

		return array();
	}
}
