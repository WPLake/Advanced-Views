<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class True_False_Field implements Markup_Field {
	use Markup_Field_Base;


	const STATE = 'state';

	public function get_template_provider(): Template_Provider {
		return new True_False_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new True_False_Variable_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new True_False_Context_Provider();
	}
}
