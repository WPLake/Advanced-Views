<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Template;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Variables\Multi\Multi_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Variables\Single\Single_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Definition_Composer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

final class Template_File_Context implements Field_Context_Provider {
	private Engines_Storage $engines_storage;
	private Variable_Definition_Composer $variable_definition_composer;
	private Multi_Variable_Describer $multi_variable_describer;
	private Single_Variable_Describer $single_variable_describer;

	public function __construct(
		Engines_Storage $engines_storage,
		Variable_Definition_Composer $variable_definition_composer,
		Multi_Variable_Describer $multi_variable_describer,
		Single_Variable_Describer $single_variable_describer
	) {
		$this->engines_storage              = $engines_storage;
		$this->variable_definition_composer = $variable_definition_composer;
		$this->multi_variable_describer     = $multi_variable_describer;
		$this->single_variable_describer    = $single_variable_describer;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$engine_meta   = $this->get_engine_meta( $layout_settings );
		$variable_meta = $this->get_variable_meta( $layout_settings );

		return array(
			'meta' => array_merge( $engine_meta, $variable_meta ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_engine_meta( Layout_Settings $layout_settings ): array {
		return array(
			'template_type'   => $layout_settings->get_type_label(),
			'template_engine' => $this->engines_storage->get_versioned_label( $layout_settings->template_engine ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_variable_meta( Layout_Settings $layout_settings ): array {
		$variables = $layout_settings->is_multiple() ?
			$this->multi_variable_describer->describe_variables( $layout_settings ) :
			$this->single_variable_describer->describe_variables( $layout_settings );

		return array(
			'template_variables' => $this->variable_definition_composer->compose_definitions( $variables ),
		);
	}
}
