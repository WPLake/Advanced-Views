<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

defined( 'ABSPATH' ) || exit;

class Image_Field implements Markup_Field {
	private Template_Provider $template_provider;
	private Variable_Provider $variable_provider;
	private Context_Provider $context_provider;
	private Settings_Provider $settings_provider;

	public function __construct() {
		$this->template_provider = new Image_Template_Provider();
		$this->variable_provider = new Image_Variable_Provider();
		$this->context_provider = new Image_Context_Provider();
		$this->settings_provider = new Image_Settings_Provider();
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
