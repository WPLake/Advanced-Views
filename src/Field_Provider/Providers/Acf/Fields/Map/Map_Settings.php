<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Avf\Map\Map_Library;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider_Base;

class Map_Settings extends Settings_Provider_Base {
	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		return array_merge(
			parent::get_conditional_fields( $field_meta ),
			array(
				Field_Settings::FIELD_MAP_MARKER_ICON,
				Field_Settings::FIELD_MAP_MARKER_ICON_TITLE,
				Field_Settings::FIELD_MAP_ADDRESS_FORMAT,
				Field_Settings::FIELD_IS_MAP_WITH_ADDRESS,
				Field_Settings::FIELD_IS_MAP_WITHOUT_GOOGLE_MAP,
			)
		);
	}

	public function get_front_assets( Field_Settings $field_settings ): array {
		$front_assets = array();

		if ( false === $field_settings->is_map_without_google_map ) {
			$front_assets[] = Map_Library::NAME;
		}

		return array_merge( parent::get_front_assets( $field_settings ), $front_assets );
	}
}
