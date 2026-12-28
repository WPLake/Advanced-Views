<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\bool;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

class Link_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = array(
			Markup_Field::VALUE    => '',
			Link_Field::TARGET     => '_self',
			Link_Field::TITLE      => '',
			Link_Field::LINK_LABEL => $field_settings->get_link_label_translation(),
		);

		$raw_value = $field_value->get_value();
		$value     = arr( $raw_value );
		$is_filled = count( $value ) > 0;

		if ( $is_filled ) {
			return self::merge_link_value( $args, $value, $field_settings->is_link_target_blank );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		return array(
			Markup_Field::VALUE      => 'https://wordpress.org/',
			Link_Field::TARGET     => '_self',
			Link_Field::TITLE      => 'wordpress.org',
			Link_Field::LINK_LABEL => $field_settings->get_link_label_translation(),
		);
	}

	/**
	 * @param array<string, string> $args
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<string, string>
	 */
	protected static function merge_link_value( array $args, array $value, bool $is_always_blank ): array {
		$target        = string( $value, Link_Field::TARGET );
		$is_target_set = strlen( $target ) > 0 || bool( $value, Link_Field::TARGET );
		$is_blank      = $is_always_blank || $is_target_set;

		$args[ Markup_Field::VALUE ] = string( $value, Link_Field::URL );
		$args[ Link_Field::TITLE ]   = string( $value, Link_Field::TITLE );
		$args[ Link_Field::TARGET ]  = $is_blank ?
			'_blank' :
			'_self';

		return $args;
	}
}
