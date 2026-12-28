<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Map_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

class Map_Field extends Map_Field_Base {
	const MAP = 'map';

	public function get_field_description(): string {
		return 'Map location.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Map_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Map_Variable();
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Map_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Map_Context();
	}
}
