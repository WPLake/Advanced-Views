<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\Template;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Multi\Multi_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\System_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\File_Context_Provider;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

final class Template_File_Context implements File_Context_Provider {
	private Engines_Storage $engines_storage;
	private Variable_Describer $variable_describer;

	public function __construct( Engines_Storage $engines_storage, Variable_Describer $variable_describer ) {
		$this->engines_storage    = $engines_storage;
		$this->variable_describer = $variable_describer;
	}

	public function get_file_context( Layout_Settings $layout_settings ): array {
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
			Multi_Variable_Describer::describe_variables( $layout_settings ) :
			System_Variable_Describer::describe_system_variables( $layout_settings );

		return array(
			'template_variables' => $this->variable_describer->compose_definitions( $variables ),
		);
	}
}
