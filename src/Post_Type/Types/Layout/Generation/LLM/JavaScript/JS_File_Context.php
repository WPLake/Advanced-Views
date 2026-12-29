<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\JavaScript;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Integration\Library\Library_Code_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;

final class JS_File_Context implements Field_Context_Provider {
	private Library_Code_Builder $code_builder;
	private Library_Meta_Composer $library_meta_composer;

	public function __construct( Library_Code_Builder $code_builder, Library_Meta_Composer $library_meta_composer ) {
		$this->code_builder          = $code_builder;
		$this->library_meta_composer = $library_meta_composer;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$libraries_pieces = $this->code_builder->build_js( $layout_settings );
		$libraries        = $this->library_meta_composer->compose_libraries_meta( $libraries_pieces );

		return array(
			'meta' => array(
				'web_component_type' => $layout_settings->get_web_component_type(),
				'libraries'          => $libraries,
			),
		);
	}
}
