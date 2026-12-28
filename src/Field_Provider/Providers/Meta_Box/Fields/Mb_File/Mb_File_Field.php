<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_File;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Mb_File_Field extends File_Field {
	public function get_field_description(): string {
		return 'Attached files.';
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Mb_File_Variable( $this->link_field );
	}
}
