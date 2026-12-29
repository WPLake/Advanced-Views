<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Item_Variable_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

class Map_Variable implements Field_Variable_Provider, Item_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		$field_meta = $field_context->get_field_meta();

		if ( 'open_street_map' === $field_meta->get_type() ) {
			return array(
				Markup_Field::VALUE => $field_context->get_field_settings()->is_map_with_address ?
					array() :
					false,
				Map_Field::MAP      => '',
			);
		}

		$value_variables = $field_meta->is_multiple() ?
			array(
				Markup_Field::VALUE => array(),
			) :
			array(
				Markup_Field::VALUE => '',
				Map_Field::LAT      => 0,
				Map_Field::LNG      => 0,
			);
		$map_variables   = array(
			Map_Field::ZOOM       => 0,
			Map_Field::CENTER_LAT => '',
			Map_Field::CENTER_LNG => '',
		);

		return array_merge( $value_variables, $map_variables );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array {
		$field_meta      = $field_context->get_field_meta();
		$is_marker_list = 'open_street_map' !== $field_meta->get_type() && $field_meta->is_multiple();

		return $is_marker_list ?
			array(
				Map_Field::LAT => '',
				Map_Field::LNG => '',
			) :
			array();
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_type = $field_value
			->get_context()
			->get_field_meta()
			->get_type();

		return 'open_street_map' === $field_type ?
			self::get_template_args_for_os( $field_value ) :
			self::get_template_args_for_google( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_template_args_for_google( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$args      = static::get_default_variables( $field_value->get_context() );

		// set the map position, so if the field has no markers, and showWhenEmpty flag,
		// then it can show the map in right position.
		$args[ Map_Field::ZOOM ]       = $field_meta->get_zoom();
		$args[ Map_Field::CENTER_LAT ] = $field_meta->get_center_lat();
		$args[ Map_Field::CENTER_LNG ] = $field_meta->get_center_lng();

		$raw_value = $field_value->get_value();
		$value     = arr( $raw_value );
		$is_filled = count( $value ) > 0;

		if ( $is_filled ) {
			$zoom = $field_meta->get_zoom();

			return $field_meta->is_multiple() ?
				self::merge_markers( $args, $value, $zoom ) :
				self::merge_marker( $args, $value );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_template_args_for_os( Raw_Field_Value $field_value ): array {
		$field_context  = $field_value->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_settings = $field_context->get_field_settings();
		$return_format  = $field_meta->get_return_format();
		$raw_value      = $field_value->get_value();

		$args = static::get_default_variables( $field_value->get_context() );

		$leaflet_formats = array(
			'leaflet',
			'osm',
		);

		if ( in_array( $return_format, $leaflet_formats, true ) ) {
			// used formatted value, as output already made by the plugin, and we just need to show it.
			// todo it doesn't work if return format is not set to 'leaflet js' (e.g. the default 'Raw data' value).
			$args[ Map_Field::MAP ] = $field_value->get_formatted_value();
		}

		// if withAddress, will be filled in the Pro class.
		if ( ! $field_settings->is_map_with_address ) {
			$args[ Markup_Field::VALUE ] = self::has_markers( $raw_value );
		}

		return $args;
	}

	/**
	 * @param array<string, mixed> $args
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<string, mixed>
	 */
	protected static function merge_marker( array $args, array $value ): array {
		$lat = string( $value, 'lat' );

		$args[ Markup_Field::VALUE ] = strlen( $lat ) > 0;
		$args[ Map_Field::ZOOM ]     = string(
			$value,
			'zoom',
			'16'
		);
		$args[ Map_Field::LAT ]      = $lat;
		$args[ Map_Field::LNG ]      = string( $value, 'lng' );

		return $args;
	}

	/**
	 * @param array<string, mixed> $args
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<string, mixed>
	 */
	protected static function merge_markers( array $args, array $value, int $default_zoom ): array {
		$markers = self::get_markers( $value );

		// the plugin doesn't support zoom, so use the default from the ACF field settings.
		$args[ Map_Field::ZOOM ]     = $default_zoom;
		$args[ Markup_Field::VALUE ] = $markers;

		return $args;
	}

	/**
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<int, array<string, string>>
	 */
	protected static function get_markers( array $value ): array {
		$markers = array();

		foreach ( $value as $item ) {
			$item = arr( $item );

			$markers[] = array(
				Map_Field::LAT => string( $item, 'lat' ),
				Map_Field::LNG => string( $item, 'lng' ),
			);
		}

		return $markers;
	}

	/**
	 * @param mixed $raw_value
	 */
	protected static function has_markers( $raw_value ): bool {
		$markers = is_array( $raw_value ) ?
			arr( $raw_value, 'markers' ) :
			array();

		return count( $markers ) > 0;
	}
}
