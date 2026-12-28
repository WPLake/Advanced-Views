<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Term\Term_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Term_Name_Link_Field extends Link_Field {
	public function get_field_description(): string {
		return 'WordPress term name linking to the term archive.';
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Term_Name_Link_Variable();
	}
}
