<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;

interface Field_Context_Provider {
	/**
	 * @return array<string,mixed>
	 */
	public function get_ui_context( Layout_Settings $layout_settings ): array;

	/**
	 * @return array<string,mixed>
	 */
	public function get_file_context( Layout_Settings $layout_settings ): array;
}
