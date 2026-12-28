<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

defined( 'ABSPATH' ) || exit;

class Image_Field implements Markup_Field {
	private Field_Template_Provider $template_provider;
	private Field_Variable_Provider $variable_provider;
	private Field_Context_Provider $context_provider;
	private Field_Settings_Provider $settings_provider;

	public function __construct() {
		$this->template_provider = new Image_Template();
		$this->variable_provider = new Image_Variable();
		$this->context_provider = new Image_Context();
		$this->settings_provider = new Image_Settings();
	}

	public function get_field_description(): string {
		return 'Single image.';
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
