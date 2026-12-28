<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

final class Color_Picker_Field implements Markup_Field {
	use Markup_Field_Base;


	const RED   = 'red';
	const GREEN = 'green';
	const BLUE  = 'blue';
	const ALPHA = 'alpha';

	public function get_template_provider(): Template_Provider {
		return new Color_Picker_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Color_Picker_Variable_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Color_Picker_Context_Provider();
	}
}
