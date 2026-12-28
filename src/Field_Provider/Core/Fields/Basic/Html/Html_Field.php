<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Html;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Html_Field implements Markup_Field {
	use Markup_Field_Base;


	const RAW_VALUE = 'raw_value';

	private bool $is_formatted_value_in_use;

	private bool $is_with_replace_new_line_to_br;

	/**
	 * @param bool $is_formatted_value_in_use Can be enabled for specific cases, e.g. ACF textarea field (to avoid adding 'p' tags)
	 * @param bool $is_with_replace_new_line_to_br Can be enabled for specific cases, e.g. ACF textarea field
	 */
	public function __construct(
		bool $is_formatted_value_in_use = true,
		bool $is_with_replace_new_line_to_br = false
	) {
		$this->is_formatted_value_in_use      = $is_formatted_value_in_use;
		$this->is_with_replace_new_line_to_br = $is_with_replace_new_line_to_br;
	}

	public function get_template_provider(): Template_Provider {
		return new Html_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Html_Variable_Provider( $this->is_formatted_value_in_use, $this->is_with_replace_new_line_to_br );
	}

	public function get_context_provider(): Context_Provider {
		return new Html_Context_Provider();
	}
}
