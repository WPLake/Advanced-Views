<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Integration\Library\Library_Code_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\JavaScript\Library_Meta_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt_Registrar;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Template\Template_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;

final class CSS_UI_Context implements Field_Context_Provider {
	private Library_Code_Builder $code_builder;
	private Library_Meta_Composer $library_meta_composer;

	public function __construct( Library_Code_Builder $code_builder, Library_Meta_Composer $library_meta_composer ) {
		$this->code_builder          = $code_builder;
		$this->library_meta_composer = $library_meta_composer;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$field_label       = __( 'CSS Snippet field.', 'acf-views' );
		$assistant_context = Template_UI_Context::compose_assistant_context( $field_label );

		$field_description = self::get_field_description();
		$template          = $layout_settings->get_markup();
		$libraries_pieces  = $this->code_builder->build_css( $layout_settings );
		$libraries         = $this->library_meta_composer->compose_libraries_meta( $libraries_pieces );

		return array(
			'assistant_context'        => $assistant_context,
			'default_assistant_format' => __( 'Provide the complete updated snippet first, followed by a brief description of the changes.', 'acf-views' ),
			'field_description'        => $field_description,
			'field_docs'               => 'https://wplake.gitbook.io/advanced-views/layouts/code-fields/css-code',
			'css_snippet'              => $layout_settings->css_code,
			'current_template'         => $template,
			'meta'                     => array( 'libraries' => $libraries ),
		);
	}

	protected static function get_field_description(): string {
		$cpt_sentences         = Layout_Cpt_Registrar::get_description_sentences();
		$css_sentences         = self::get_css_description_sentences();
		$description_sentences = array_merge( $cpt_sentences, $css_sentences );

		return implode( ' ', $description_sentences );
	}

	/**
	 * @return string[]
	 */
	protected static function get_css_description_sentences(): array {
		return array(
			__( "The CSS Snippet holds the Layout's styles, which are loaded on demand: only on pages where the Layout is rendered with a non-empty output.", 'acf-views' ),
			__( 'The following aliases are replaced with the actual selectors, so prefer them as a shorter alternative to writing the class names:', 'acf-views' ),
			__( "1. '#layout' as a unique instance selector, will be replaced with '.avf-layout--id--{x}'.", 'acf-views' ),
			__( "2. '#layout__' as a full element selector, so '#layout__element' will be replaced with '.avf-layout--id--{x} .avf-layout__element'.", 'acf-views' ),
			__( "3. '#this' as a short element selector, so '#this__element' will be replaced with '.avf-layout__element'.", 'acf-views' ),
			__( 'All the aliases are compatible with the BEM name option.', 'acf-views' ),
			__( 'The template is a separate field, which the user can change.', 'acf-views' ),
			__( 'For straightforward styling (e.g. bold text), solve it with CSS and do not ask for template changes, unless an extra div or wrapper is needed.', 'acf-views' ),
			__( 'If the template has to change too, report the template and the style changes separately, and explicitly offer the user the options to choose from.', 'acf-views' ),
			__( 'Always provide the whole updated snippet, not only the parts to change.', 'acf-views' ),
		);
	}
}
