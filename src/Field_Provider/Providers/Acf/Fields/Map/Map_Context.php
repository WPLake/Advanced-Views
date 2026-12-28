<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Map_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Map_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$field_meta = $field_context->get_field_meta();

		if ( 'open_street_map' === $field_meta->get_type() ) {
			$value = $field_context->get_field_settings()->is_map_with_address ?
				Variable_Description::list()
					->description( 'Addresses of the markers.' ) :
				Variable_Description::bool()
					->description( 'Whether the map has markers.' );

			return array(
				Markup_Field::VALUE => $value,
				Map_Field::MAP      => Variable_Description::string()
					->description( 'HTML of the map.' ),
			);
		}

		$marker = array(
			Map_Field_Base::LAT => Variable_Description::string()
				->description( 'Latitude of the marker.' ),
			Map_Field_Base::LNG => Variable_Description::string()
				->description( 'Longitude of the marker.' ),
		);
		$map    = array(
			Map_Field_Base::ZOOM => Variable_Description::int()
				->description( 'Zoom level.' ),
			Map_Field_Base::CENTER_LAT => Variable_Description::string()
				->description( 'Latitude of the map center.' ),
			Map_Field_Base::CENTER_LNG => Variable_Description::string()
				->description( 'Longitude of the map center.' ),
		);

		if ( $field_meta->is_multiple() ) {
			$markers = array(
				Markup_Field::VALUE => Variable_Description::list()
					->description( 'Markers of the map.' )
					->nested( $marker ),
			);

			return array_merge( $markers, $map );
		}

		$value = array(
			Markup_Field::VALUE => Variable_Description::bool()
				->description( 'Whether the map has a marker.' ),
		);

		return array_merge( $value, $marker, $map );
	}
}
