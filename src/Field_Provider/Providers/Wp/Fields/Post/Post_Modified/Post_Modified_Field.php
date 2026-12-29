<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Modified;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Value_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Modified_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_template_provider(): Field_Template_Provider {
		return new Post_Modified_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Post_Modified_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		$value_description = Variable_Description::string()
			->example( '2000-01-01' )
			->description( __( "Last modification date in the site's date format.", 'acf-views' ) );

		return new Value_Context( __( 'WordPress post last modification date.', 'acf-views' ), $value_description );
	}
}
