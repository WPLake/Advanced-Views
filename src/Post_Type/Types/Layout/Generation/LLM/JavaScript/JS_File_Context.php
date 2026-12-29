<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\JavaScript;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;

final class JS_File_Context implements Field_Context_Provider {
	public function get_field_context( Layout_Settings $layout_settings ): array {
		return array(
			'meta' => array(
				'web_component_type' => $layout_settings->get_web_component_type(),
			),
		);
	}
}
