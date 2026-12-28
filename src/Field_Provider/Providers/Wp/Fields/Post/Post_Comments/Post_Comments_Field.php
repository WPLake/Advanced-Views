<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

final class Post_Comments_Field implements Markup_Field {
	use Markup_Field_Base;


	const AUTHOR_NAME = 'author_name';
	const CONTENT     = 'content';
	const COMMENT_ID  = 'comment_id';

	public function get_template_provider(): Template_Provider {
		return new Post_Comments_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Post_Comments_Variable_Provider();
	}

	public function get_settings_provider(): Settings_Provider {
		return new Post_Comments_Settings_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Post_Comments_Context_Provider();
	}
}
