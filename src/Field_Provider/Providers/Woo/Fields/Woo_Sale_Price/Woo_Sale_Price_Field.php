<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Sale_Price;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\Value_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Woo_Sale_Price_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_field_description(): string {
		return 'WooCommerce product sale price.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Woo_Sale_Price_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Woo_Sale_Price_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Value_Context(
			Variable_Description::string()
				->description( 'Discounted price without currency symbol, empty when not set.' )
		);
	}
}
