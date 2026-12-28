<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

defined( 'ABSPATH' ) || exit;

final class Post_Thumbnail_Field implements Markup_Field {
	private Field_Template_Provider $template_provider;
	private Field_Variable_Provider $variable_provider;
	private Field_Context_Provider $context_provider;
	private Field_Settings_Provider $settings_provider;

	public function __construct( Image_Field $image_field ) {
		$image_variable_provider = $image_field->get_variable_provider();

		$this->template_provider = $image_field->get_template_provider();
		$this->variable_provider = new Post_Thumbnail_Variable( $image_variable_provider );
		$this->context_provider = new Image_Context( 'WordPress post featured image.' );
		$this->settings_provider = $image_field->get_settings_provider();
	}

	public function get_template_provider(): Field_Template_Provider {
		return $this->template_provider;
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return $this->variable_provider;
	}

	public function get_context_provider(): Field_Context_Provider {
		return $this->context_provider;
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return $this->settings_provider;
	}
}
