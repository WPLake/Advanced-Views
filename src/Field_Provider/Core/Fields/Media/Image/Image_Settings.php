<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Avf\Lightbox\Lightbox_Library;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Libraries\Light_Gallery\Light_Gallery_Library;

defined( 'ABSPATH' ) || exit;

class Image_Settings implements Field_Settings_Provider {
	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		$conditional_fields = array( Field_Settings::FIELD_IMAGE_SIZE );

		$self_repeatable_meta = $field_meta->get_self_repeatable_meta();

		// repeatable fields aren't supported (they've markup like a repeater field).
		if ( null === $self_repeatable_meta ) {
			$conditional_fields = array_merge(
				$conditional_fields,
				array(
					Field_Settings::FIELD_LIGHTBOX_TYPE,
					Field_Settings::FIELD_GALLERY_WITH_LIGHT_BOX,
				)
			);
		}

		return $conditional_fields;
	}

	public function is_sub_fields_supported(): bool {
		return false;
	}

	public function get_front_assets( Field_Settings $field_settings ): array {
		$front_assets = array();

		switch ( $field_settings->lightbox_type ) {
			case 'simple':
				$front_assets[] = Lightbox_Library::NAME;
				break;
			case 'lightgallery_v2':
				$front_assets[] = Light_Gallery_Library::NAME;
				break;
		}

		return $front_assets;
	}
}
