<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Author;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Post_Author_Field extends User_Field {
	public function get_template_provider(): Field_Template_Provider {
		return new Post_Author_Template( $this->link_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Post_Author_Variable( $this->link_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Post_Author_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return $this->create_context_provider( __( 'WordPress post author.', 'acf-views' ) );
	}
}
