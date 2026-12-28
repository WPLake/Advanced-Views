<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Mb_Taxonomy_Field extends Taxonomy_Field {
	public function get_field_description(): string {
		return 'Taxonomy terms selected in the field.';
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Mb_Taxonomy_Variable( $this->link_field );
	}
}
