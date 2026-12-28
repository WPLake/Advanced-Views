<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

interface Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description> Descriptions of the template variables
	 */
	public function describe_template_variable( Field_Context $field_context ): Variable_Description;
}
