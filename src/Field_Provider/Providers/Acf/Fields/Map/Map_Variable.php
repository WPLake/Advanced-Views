<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

class Map_Variable implements Field_Variable_Provider {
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
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return self::get_validation_args( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_template_args_for_google( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$args      = self::get_google_default_args( $field_meta );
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

		$args = array(
			Markup_Field::VALUE => $field_settings->is_map_with_address ?
				array() :
				false,
			Map_Field::MAP   => '',
		);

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
	 * @return array<string, mixed>
	 */
	protected static function get_validation_args( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$type       = $field_meta->get_type();

		return 'open_street_map' === $type ?
			self::get_os_validation_args( $field_value ) :
			self::get_google_validation_args( $field_meta );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_google_validation_args( Field_Meta $field_meta ): array {
		$args        = self::get_google_default_args( $field_meta );
		$marker_args = array(
			Map_Field::LAT => '1',
			Map_Field::LNG => '1',
		);

		if ( $field_meta->is_multiple() ) {
			$multiple_args = array(
				Markup_Field::VALUE => array( $marker_args ),
			);

			return array_merge( $args, $multiple_args );
		}

		$single_args = array(
			Markup_Field::VALUE => '1',
			Map_Field::ZOOM     => '1',
		);

		return array_merge(
			$args,
			$marker_args,
			$single_args
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_os_validation_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value->get_context()->get_field_settings();

		return array(
			Markup_Field::VALUE => $field_settings->is_map_with_address ?
				array() :
				true,
			Map_Field::MAP   => '<iframe src="https://www.openstreetmap.org/export/embed.html?bbox=5.390371665521,50.7343356,14.857431134479,56.3593356&amp;marker=53.5500279,10.0136948" height="400" width="425" frameborder="0" scrolling="no" marginheight="0" marginwidth="0"></iframe>',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	protected static function get_google_default_args( Field_Meta $field_meta ): array {
		$value_args = $field_meta->is_multiple() ?
			array(
				Markup_Field::VALUE => array(),
			) :
			array(
				Markup_Field::VALUE => '',
				Map_Field::LAT   => 0,
				Map_Field::LNG   => 0,
			);

		// set default values, so if the field has no markers, and showWhenEmpty flag,
		// then it can show the map in right position.
		$map_args = array(
			Map_Field::ZOOM       => $field_meta->get_zoom(),
			Map_Field::CENTER_LAT => $field_meta->get_center_lat(),
			Map_Field::CENTER_LNG => $field_meta->get_center_lng(),
		);

		return array_merge( $value_args, $map_args );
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
