<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Email;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\Value_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

final class Comment_Author_Email_Field implements Markup_Field {
	use Markup_Field_Base;

	public function get_template_provider(): Template_Provider {
		return new Comment_Author_Email_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Comment_Author_Email_Variable_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Value_Context_Provider(
			Variable_Description::string()
				->description( 'Email of the comment author.' )
		);
	}
}
