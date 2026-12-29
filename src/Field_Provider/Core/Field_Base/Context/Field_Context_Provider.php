<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

interface Field_Context_Provider {
	/**
	 * @return Variable_Description Description of the template variable
	 */
	public function describe_template_variable( Field_Context $field_context ): Variable_Description;
}
