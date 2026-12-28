<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

final class Template_Context_Provider implements Field_Context_Provider {
	private Engines_Storage $engines_storage;

	public function __construct( Engines_Storage $engines_storage ) {
		$this->engines_storage = $engines_storage;
	}

	public function get_ui_context( Layout_Settings $layout_settings ): array {
		$extended_meta = array_merge(
			$this->get_meta( $layout_settings ),
			$this->get_ui_meta()
		);

		// translators: %s: plugin name.
		$assistant_context = __( 'WordPress. %s plugin. Layout: Template field.', 'acf-views' );

		return array(
			'assistant_context'        => sprintf( $assistant_context, Plugin::get_name() ),
			'default_assistant_format' => __( 'Provide the complete updated template first, followed by a brief description of the changes.', 'acf-views' ),
			'default_template'         => $layout_settings->markup,
			'custom_template'          => $layout_settings->custom_markup,
			'meta'                     => $extended_meta,
		);
	}

	public function get_file_context( Layout_Settings $layout_settings ): array {
		return array(
			'meta' => $this->get_meta( $layout_settings ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_meta( Layout_Settings $layout_settings ): array {
		return array(
			'template_type'   => $layout_settings->get_type_label(),
			'template_engine' => $this->engines_storage->get_versioned_label( $layout_settings->template_engine ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_ui_meta(): array {
		$available_engines = $this->engines_storage->get_available_engines();

		$description_sentences = array_merge(
			Layout_Cpt::get_description_sentences(),
			$this->get_ui_description_sentences()
		);

		return array(
			'available_engines' => $this->engines_storage->get_versioned_labels( $available_engines ),
			'field_description' => implode( ' ', $description_sentences ),
		);
	}

	/**
	 * @return string[]
	 */
	protected function get_ui_description_sentences(): array {
		return array(
			__( 'Users can create Layouts of different types, nest one Layout inside another, customize layout templates, and switch between template engines on a per-Layout basis.', 'acf-views' ),
			__( "Adding template fields through the plugin's field list is the recommended approach.", 'acf-views' ),
			__( 'Selected fields are automatically added to the default template, while their values are loaded and formatted by the plugin, which handles the necessary database-to-template value conversions.', 'acf-views' ),
			__( "If a user reports that a required field is missing from the plugin's field list, consider the following alternatives:", 'acf-views' ),
			__( '1. Call functions directly in the template, if supported by the selected template engine.', 'acf-views' ),
			__( '2. Ask to switch to another template engine that supports the required functionality.', 'acf-views' ),
			__( '3. Ask to provide and modify the PHP Controller field. This approach is particularly useful for complex cases, as it keeps the template clean and prevents it from becoming overloaded with data-processing logic.', 'acf-views' ),
		);
	}
}
