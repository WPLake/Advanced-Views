<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

defined( 'ABSPATH' ) || exit;

final class Post_Thumbnail_Field implements Markup_Field {
	private Template_Provider $template_provider;
	private Variable_Provider $variable_provider;
	private Context_Provider $context_provider;
	private Settings_Provider $settings_provider;

	public function __construct( Image_Field $image_field ) {
		$this->template_provider = $image_field->get_template_provider();
		$this->variable_provider = new Post_Thumbnail_Variable_Provider( $image_field->get_variable_provider() );
		$this->context_provider = $image_field->get_context_provider();
		$this->settings_provider = $image_field->get_settings_provider();
	}

	public function get_template_provider(): Template_Provider {
		return $this->template_provider;
	}

	public function get_variable_provider(): Variable_Provider {
		return $this->variable_provider;
	}

	public function get_context_provider(): Context_Provider {
		return $this->context_provider;
	}

	public function get_settings_provider(): Settings_Provider {
		return $this->settings_provider;
	}
}
