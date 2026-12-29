<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Url;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;

final class Url_Field extends Link_Field {
	public function get_variable_provider(): Field_Variable_Provider {
		return new Url_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Link_Context( __( 'Web address.', 'acf-views' ) );
	}
}
