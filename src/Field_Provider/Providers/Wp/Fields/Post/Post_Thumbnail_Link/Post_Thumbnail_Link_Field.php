<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

final class Post_Thumbnail_Link_Field implements Markup_Field {
	use Markup_Field_Base;


	const HREF = 'href';

	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	public function get_template_provider(): Template_Provider {
		return new Post_Thumbnail_Link_Template_Provider( $this->image_field );
	}

	public function get_variable_provider(): Variable_Provider {
		return new Post_Thumbnail_Link_Variable_Provider( $this->image_field );
	}

	public function get_settings_provider(): Settings_Provider {
		return new Post_Thumbnail_Link_Settings_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Post_Thumbnail_Link_Context_Provider( $this->image_field->get_context_provider() );
	}
}
