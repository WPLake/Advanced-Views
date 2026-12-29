<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt_Registrar;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Template\Template_File_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Template\Template_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

final class Controller_UI_Context implements Field_Context_Provider {
	private Template_File_Context $file_context_provider;

	public function __construct( Template_File_Context $file_context_provider ) {
		$this->file_context_provider = $file_context_provider;
	}

	public function get_field_context( Layout_Settings $layout_settings ): array {
		$field_label       = __( 'PHP Controller field.', 'acf-views' );
		$assistant_context = Template_UI_Context::compose_assistant_context( $field_label );

		$field_description = self::get_field_description();
		$meta              = $this->get_template_meta( $layout_settings );
		$template          = $layout_settings->get_markup();

		return array(
			'assistant_context'        => $assistant_context,
			'default_assistant_format' => __( 'Provide the complete updated snippet first, followed by a brief description of the changes.', 'acf-views' ),
			'field_description'        => $field_description,
			'field_docs'               => 'https://wplake.gitbook.io/advanced-views/layouts/code-fields/layout-controller',
			'custom_snippet'           => $layout_settings->php_variables,
			'template'                 => $template,
			'meta'                     => $meta,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_template_meta( Layout_Settings $layout_settings ): array {
		$file_context = $this->file_context_provider->get_field_context( $layout_settings );
		$file_meta    = arr( $file_context, 'meta' );

		$key_names = array(
			'template_type',
			'template_variables',
		);
		$keys      = array_flip( $key_names );

		return array_intersect_key( $file_meta, $keys );
	}

	protected static function get_field_description(): string {
		$cpt_sentences         = Layout_Cpt_Registrar::get_description_sentences();
		$method_sentences      = self::get_method_description_sentences();
		$description_sentences = array_merge( $cpt_sentences, $method_sentences );

		return implode( ' ', $description_sentences );
	}

	/**
	 * @return string[]
	 */
	protected static function get_method_description_sentences(): array {
		return array(
			__( 'The PHP Controller is a snippet that returns an instance of a class extending Layout_Controller_Base, with the following methods:', 'acf-views' ),
			__( 'get_variables() returns extra template variables as a name => value array, which are merged over the default ones, so a matching name overrides the default. Dashes and spaces in names become underscores.', 'acf-views' ),
			__( 'get_variables_for_validation() returns the variables used to validate the template when the Layout is saved. It calls get_variables() by default; override it to return dummy data if real values are not available then.', 'acf-views' ),
			__( 'get_default_variables() returns the variables the plugin has already filled for the template, such as the selected field values.', 'acf-views' ),
			__( "get_custom_arguments() returns the values passed through the shortcode's custom-arguments attribute. It is empty during validation.", 'acf-views' ),
			__( 'get_container() returns the PSR-11 dependency injection container for resolving services, or null if none is available.', 'acf-views' ),
			__( 'The template is a separate field, which the user can change. It receives the variables of the PHP Controller.', 'acf-views' ),
		);
	}
}
