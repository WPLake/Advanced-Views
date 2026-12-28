<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Color_Picker_Field implements Markup_Field {
	use Markup_Field_Base;


	const RED   = 'red';
	const GREEN = 'green';
	const BLUE  = 'blue';
	const ALPHA = 'alpha';

	public function get_field_description(): string {
		return 'Color chosen in a color picker.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Color_Picker_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Color_Picker_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Color_Picker_Context();
	}
}
