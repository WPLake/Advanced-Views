<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Post_Thumbnail_Link_Field implements Markup_Field {
	use Markup_Field_Base;


	const HREF = 'href';

	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	public function get_field_description(): string {
		return 'WordPress post featured image linking to the post.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Post_Thumbnail_Link_Template( $this->image_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Post_Thumbnail_Link_Variable( $this->image_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Post_Thumbnail_Link_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Post_Thumbnail_Link_Context( $this->image_field->get_context_provider() );
	}
}
