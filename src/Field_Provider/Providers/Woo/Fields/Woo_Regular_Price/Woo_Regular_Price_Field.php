<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Regular_Price;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Value_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Woo_Regular_Price_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_template_provider(): Field_Template_Provider {
		return new Woo_Regular_Price_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Woo_Regular_Price_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		$value_description = Variable_Description::string()
			->description( __( 'Price outside of sales, without currency symbol.', 'acf-views' ) );

		return new Value_Context( __( 'WooCommerce product regular price.', 'acf-views' ), $value_description );
	}
}
