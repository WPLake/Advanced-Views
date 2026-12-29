<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Value_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Mb_Map_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_template_provider(): Field_Template_Provider {
		return new Mb_Map_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Mb_Map_Variable();
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Mb_Map_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		$value_description = Variable_Description::string()
			->description( __( 'HTML of the map.', 'acf-views' ) );

		return new Value_Context( __( 'Map location.', 'acf-views' ), $value_description );
	}
}
