<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Pro_Stub;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\Value_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Pro_Stub_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_template_provider(): Field_Template_Provider {
		return new Pro_Stub_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Pro_Stub_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		$value_description = Variable_Description::string()
			->description( __( 'Always empty: the field requires the Pro version.', 'acf-views' ) );

		return new Value_Context( __( 'Field type that is available in the Pro edition only.', 'acf-views' ), $value_description );
	}
}
