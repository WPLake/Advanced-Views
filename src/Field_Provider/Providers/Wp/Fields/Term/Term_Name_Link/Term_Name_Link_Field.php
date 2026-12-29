<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Term\Term_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Term_Name_Link_Field extends Link_Field {
	public function get_variable_provider(): Field_Variable_Provider {
		return new Term_Name_Link_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Link_Context( __( 'WordPress term name linking to the term archive.', 'acf-views' ) );
	}
}
