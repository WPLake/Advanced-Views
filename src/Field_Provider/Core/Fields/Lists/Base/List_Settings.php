<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Splide\Splide_Library;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider_Base;

class List_Settings extends Settings_Provider_Base {
	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		return $field_meta->is_multiple() ?
			array(
				Field_Settings::FIELD_OPTIONS_DELIMITER,
			) :
			array();
	}

	/**
	 * @param string[] $parent_assets
	 *
	 * @return string[]
	 */
	protected function get_link_front_assets( array $parent_assets, Field_Settings $field_settings ): array {
		$splide_assets = Splide_Library::get_field_front_assets( $field_settings );

		return array_merge( $parent_assets, $splide_assets );
	}

	/**
	 * @param string[] $parent_fields
	 *
	 * @return string[]
	 */
	protected function get_link_conditional_fields( array $parent_fields, Field_Meta $field_meta ): array {
		$conditional_fields = array(
			Field_Settings::FIELD_LINK_LABEL,
			Field_Settings::FIELD_IS_LINK_TARGET_BLANK,
			Field_Settings::FIELD_ACF_VIEW_ID,
		);

		if ( $field_meta->is_multiple() ) {
			$conditional_fields[] = Field_Settings::FIELD_SLIDER_TYPE;
		}

		return array_merge( $parent_fields, $conditional_fields );
	}
}
