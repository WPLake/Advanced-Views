<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Author;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

final class Post_Author_Field extends User_Field {
	public function get_template_provider(): Template_Provider {
		return new Post_Author_Template_Provider( $this->link_field );
	}

	public function get_variable_provider(): Variable_Provider {
		return new Post_Author_Variable_Provider( $this->link_field );
	}

	public function get_settings_provider(): Settings_Provider {
		return new Post_Author_Settings_Provider();
	}
}
