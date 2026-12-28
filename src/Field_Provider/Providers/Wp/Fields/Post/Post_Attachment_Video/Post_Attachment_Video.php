<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Attachment_Video;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Attachment_Video implements Markup_Field {
	use Markup_Field_Base;


	const MIME_TYPE = 'mime_type';

	public function get_field_description(): string {
		return 'Video of the WordPress attachment.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Post_Attachment_Video_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Post_Attachment_Video_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Post_Attachment_Video_Context();
	}
}
