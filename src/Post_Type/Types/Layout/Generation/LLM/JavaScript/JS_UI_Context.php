<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\JavaScript;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt_Registrar;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Template\Template_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

final class JS_UI_Context implements Field_Context_Provider {
	private JS_File_Context $file_context_provider;

	public function __construct( JS_File_Context $file_context_provider ) {
		$this->file_context_provider = $file_context_provider;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$field_label       = __( 'JavaScript Snippet field.', 'acf-views' );
		$assistant_context = Template_UI_Context::compose_assistant_context( $field_label );

		$field_description = self::get_field_description();
		$file_context      = $this->file_context_provider->get_field_context( $layout_settings );
		$meta              = arr( $file_context, 'meta' );
		$template          = $layout_settings->get_markup();

		return array(
			'assistant_context'        => $assistant_context,
			'default_assistant_format' => __( 'Provide the complete updated snippet first, followed by a brief description of the changes.', 'acf-views' ),
			'field_description'        => $field_description,
			'field_docs'               => 'https://wplake.gitbook.io/advanced-views/layouts/code-fields/javascript-code',
			'js_snippet'               => $layout_settings->js_code,
			'current_template'         => $template,
			'meta'                     => $meta,
		);
	}

	protected static function get_field_description(): string {
		$cpt_sentences         = Layout_Cpt_Registrar::get_description_sentences();
		$js_sentences          = self::get_js_description_sentences();
		$description_sentences = array_merge( $cpt_sentences, $js_sentences );

		return implode( ' ', $description_sentences );
	}

	/**
	 * @return string[]
	 */
	protected static function get_js_description_sentences(): array {
		return array(
			__( "The JavaScript Snippet holds the Layout's scripts, which are loaded on demand, as a module: only on pages where the Layout is used.", 'acf-views' ),
			__( "The web_component_type defines how the snippet is run. Unless it is 'none', the snippet is automatically wrapped into a web component registration, so don't register the component yourself. Direct 'this' usage is expected: the snippet runs once per instance, and 'this' is the current instance.", 'acf-views' ),
			__( "1. 'classic': the elements are queried through 'this'.", 'acf-views' ),
			__( "2. 'shadow_root_template' and 'shadow_dom': the Layout is in the Shadow DOM, so the elements are queried through 'this.shadowRoot'.", 'acf-views' ),
			__( "3. 'none': the snippet is plain JavaScript without the instance context, e.g. for the WP Interactivity API.", 'acf-views' ),
			__( 'Never omit semicolons, as line breaks are removed on output.', 'acf-views' ),
			__( 'Import statements are moved to the top of the module automatically.', 'acf-views' ),
			__( "The setup of the interactive libraries enabled in the field settings is added to the snippet automatically, between the '/* {library} : {piece} (auto-discover-begin) */' and '/* {library} : {piece} (auto-discover-end) */' comments. Keep these blocks and their comments.", 'acf-views' ),
			__( 'The template is a separate field, which the user can change.', 'acf-views' ),
			__( 'If the template has to change too, report the template and the script changes separately.', 'acf-views' ),
			__( 'Always provide the whole updated snippet, not only the parts to change.', 'acf-views' ),
		);
	}
}
