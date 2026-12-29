<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Taxonomy_Terms;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Taxonomy_Terms_Field extends Taxonomy_Field {
	public function get_variable_provider(): Field_Variable_Provider {
		return new Taxonomy_Terms_Variable( $this->link_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Taxonomy_Terms_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return $this->create_context_provider( __( 'Taxonomy terms of the WordPress post.', 'acf-views' ) );
	}
}
