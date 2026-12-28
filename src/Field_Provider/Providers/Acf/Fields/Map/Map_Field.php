<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Map_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

class Map_Field extends Map_Field_Base {
	const MAP = 'map';

	public function get_template_provider(): Template_Provider {
		return new Map_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Map_Variable_Provider();
	}

	public function get_settings_provider(): Settings_Provider {
		return new Map_Settings_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Map_Context_Provider();
	}
}
