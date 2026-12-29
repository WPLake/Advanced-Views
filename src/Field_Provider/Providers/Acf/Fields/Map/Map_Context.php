<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Map_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Map_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$field_meta = $field_context->get_field_meta();
		$type       = $field_meta->get_type();

		if ( 'open_street_map' === $type ) {
			return self::describe_open_street_map( $field_context );
		}

		$is_multiple = $field_meta->is_multiple();
		$variables   = $is_multiple ?
			self::get_multiple_marker_variables() :
			self::get_single_marker_variables();

		return Variable_Description::object()
			->description( __( 'Map location.', 'acf-views' ) )
			->nested( $variables );
	}

	protected static function describe_open_street_map( Field_Context $field_context ): Variable_Description {
		$variables = self::get_open_street_map_variables( $field_context );

		return Variable_Description::object()
			->description( __( 'Map location.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_multiple_marker_variables(): array {
		$marker_variables = self::get_marker_variables();
		$view_variables   = self::get_view_variables();

		$list_variables = array(
			Markup_Field::VALUE => Variable_Description::list()
				->description( __( 'Markers of the map.', 'acf-views' ) )
				->nested( $marker_variables ),
		);

		return array_merge( $list_variables, $view_variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_single_marker_variables(): array {
		$marker_variables = self::get_marker_variables();
		$view_variables   = self::get_view_variables();

		$value_variables = array(
			Markup_Field::VALUE => Variable_Description::bool()
				->description( __( 'Whether the map has a marker.', 'acf-views' ) ),
		);

		return array_merge(
			$value_variables,
			$marker_variables,
			$view_variables
		);
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_marker_variables(): array {
		return array(
			Map_Field_Base::LAT => Variable_Description::string()
				->description( __( 'Latitude of the marker.', 'acf-views' ) ),
			Map_Field_Base::LNG => Variable_Description::string()
				->description( __( 'Longitude of the marker.', 'acf-views' ) ),
		);
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_view_variables(): array {
		return array(
			Map_Field_Base::ZOOM => Variable_Description::int()
				->description( __( 'Zoom level.', 'acf-views' ) ),
			Map_Field_Base::CENTER_LAT => Variable_Description::string()
				->description( __( 'Latitude of the map center.', 'acf-views' ) ),
			Map_Field_Base::CENTER_LNG => Variable_Description::string()
				->description( __( 'Longitude of the map center.', 'acf-views' ) ),
		);
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_open_street_map_variables( Field_Context $field_context ): array {
		$value = $field_context->get_field_settings()->is_map_with_address ?
			Variable_Description::list()
				->description( __( 'Addresses of the markers.', 'acf-views' ) ) :
			Variable_Description::bool()
				->description( __( 'Whether the map has markers.', 'acf-views' ) );

		return array(
			Markup_Field::VALUE => $value,
			Map_Field::MAP      => Variable_Description::string()
				->description( __( 'HTML of the map.', 'acf-views' ) ),
		);
	}
}
