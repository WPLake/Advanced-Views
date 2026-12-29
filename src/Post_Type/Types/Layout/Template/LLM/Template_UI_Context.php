<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

final class Template_UI_Context implements Field_Context_Provider {
	private Engines_Storage $engines_storage;
	private Template_File_Context $file_context_provider;

	public function __construct( Engines_Storage $engines_storage, Template_File_Context $file_context_provider ) {
		$this->engines_storage       = $engines_storage;
		$this->file_context_provider = $file_context_provider;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$file_context = $this->file_context_provider->get_field_context( $layout_settings );
		$engines_meta = $this->get_available_engines_meta();
		$meta         = array_merge( arr( $file_context, 'meta' ), $engines_meta );

		// translators: %s: plugin name.
		$context_template  = __( 'WordPress. %s plugin. Layout: Template field.', 'acf-views' );
		$plugin_name       = Plugin::get_name();
		$assistant_context = sprintf( $context_template, $plugin_name );

		$field_description = self::get_field_description();

		return array(
			'assistant_context'        => $assistant_context,
			'default_assistant_format' => __( 'Provide the complete updated template first, followed by a brief description of the changes.', 'acf-views' ),
			'field_description'        => $field_description,
			'default_template'         => $layout_settings->markup,
			'custom_template'          => $layout_settings->custom_markup,
			'meta'                     => $meta,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_available_engines_meta(): array {
		$available_engines = $this->engines_storage->get_available_engines();

		return array(
			'available_engines' => $this->engines_storage->get_versioned_labels( $available_engines ),
		);
	}

	protected static function get_field_description(): string {
		$cpt_sentences         = Layout_Cpt::get_description_sentences();
		$ui_sentences          = self::get_ui_description_sentences();
		$description_sentences = array_merge( $cpt_sentences, $ui_sentences );

		return implode( ' ', $description_sentences );
	}

	/**
	 * @return string[]
	 */
	protected static function get_ui_description_sentences(): array {
		return array(
			__( 'Users can create layouts of different types, nest one layout inside another, customize layout templates, and switch between template engines on a per-layout basis.', 'acf-views' ),
			__( 'The layout type determines which data sources are available. For example, "current" user name cannot be displayed directly within a post layout.', 'acf-views' ),
			__( "Adding template fields through the plugin's field list is the recommended approach.", 'acf-views' ),
			__( 'Selected fields are automatically added to the default template, while their values are loaded and formatted by the plugin, which handles the necessary database-to-template value conversions.', 'acf-views' ),
			__( "If a user reports that a required field is missing from the plugin's field list, consider the following alternatives:", 'acf-views' ),
			__( '1. Call functions directly in the template, if supported by the selected template engine.', 'acf-views' ),
			__( '2. Ask to switch to another template engine that supports the required functionality.', 'acf-views' ),
			__( '3. Ask to provide and modify the PHP Controller field. This approach is particularly useful for complex cases, as it keeps the template clean and prevents it from becoming overloaded with data-processing logic.', 'acf-views' ),
		);
	}
}
