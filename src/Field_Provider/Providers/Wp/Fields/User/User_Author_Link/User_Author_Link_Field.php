<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\User\User_Author_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

final class User_Author_Link_Field extends Link_Field {
	public function get_variable_provider(): Variable_Provider {
		return new User_Author_Link_Variable_Provider();
	}
}
