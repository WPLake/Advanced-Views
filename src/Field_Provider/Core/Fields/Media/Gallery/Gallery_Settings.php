<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Light_Gallery\Light_Gallery_Library;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Macy\Macy_Library;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Avf\Masonry\Masonry_Library;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Splide\Splide_Library;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider_Base;

class Gallery_Settings extends Settings_Provider_Base {
	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		$conditional_fields = $this->image_field->get_settings_provider()->get_conditional_fields( $field_meta );

		// repeatable fields aren't supported (they've markup like a repeater field).
		$self_repeatable_meta = $field_meta->get_self_repeatable_meta();

		if ( null === $self_repeatable_meta ) {
			$conditional_fields[] = Field_Settings::FIELD_GALLERY_TYPE;
			$conditional_fields[] = Field_Settings::FIELD_SLIDER_TYPE;
		}

		return $conditional_fields;
	}

	public function get_front_assets( Field_Settings $field_settings ): array {
		$front_assets = $this->image_field->get_settings_provider()->get_front_assets( $field_settings );

		$gallery_assets = array(
			'masonry'         => Masonry_Library::NAME,
			'lightgallery_v2' => Light_Gallery_Library::NAME,
			'macy_v2'         => Macy_Library::NAME,
		);

		if ( key_exists( $field_settings->gallery_type, $gallery_assets ) ) {
			$front_assets[] = $gallery_assets[ $field_settings->gallery_type ];
		}

		if ( 'splide_v4' === $field_settings->slider_type ) {
			$front_assets[] = Splide_Library::NAME;
		}

		return $front_assets;
	}
}
