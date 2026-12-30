<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Field_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;

final class Layout_Fs_Fields extends Fs_Fields {
	/**
	 * @return Field_File[]
	 */
	protected function get_own_field_files(): array {
		return array(
			new Field_File( 'controller.php', 'php_variables' ),
		);
	}
}
