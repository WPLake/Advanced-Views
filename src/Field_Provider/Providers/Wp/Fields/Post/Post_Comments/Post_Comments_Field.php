<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Post_Comments_Field implements Markup_Field {
	use Markup_Field_Base;


	const AUTHOR_NAME = 'author_name';
	const CONTENT     = 'content';
	const COMMENT_ID  = 'comment_id';

	public function get_field_description(): string {
		return 'Comments of the WordPress post.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Post_Comments_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Post_Comments_Variable();
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Post_Comments_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Post_Comments_Context();
	}
}
