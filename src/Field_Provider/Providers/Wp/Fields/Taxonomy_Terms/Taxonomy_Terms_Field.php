<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Taxonomy_Terms;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

final class Taxonomy_Terms_Field extends Taxonomy_Field {
	public function get_variable_provider(): Variable_Provider {
		return new Taxonomy_Terms_Variable_Provider( $this->link_field );
	}

	public function get_settings_provider(): Settings_Provider {
		return new Taxonomy_Terms_Settings_Provider();
	}
}
