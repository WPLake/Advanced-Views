<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Hint;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Hint\Prompt_Hint_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Selection_Cpt_Registrar;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Query_Preview_Composer;

final class Controller_Context_Composer {
	private Query_Preview_Composer $query_preview_composer;

	public function __construct( Query_Preview_Composer $query_preview_composer ) {
		$this->query_preview_composer = $query_preview_composer;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_field_context( Post_Selection_Settings $selection_settings ): array {
		$assistant_context = self::compose_assistant_context();
		$field_description = self::get_field_description();
		$query_preview     = $this->query_preview_composer->compose_generic_preview( $selection_settings );

		return array(
			'assistant_context'        => $assistant_context,
			'default_assistant_format' => __( 'Provide the complete updated snippet first, followed by a brief description of the changes.', 'acf-views' ),
			'field_description'        => $field_description,
			'field_docs'               => 'https://wplake.gitbook.io/advanced-views/post-selections/code-fields/selection-controller',
			'php_snippet'              => $selection_settings->extra_query_arguments,
			'query_preview'            => $query_preview,
		);
	}

	protected static function compose_assistant_context(): string {
		$prefix = Prompt_Hint_Composer::compose_context_prefix();

		$parts = array(
			$prefix,
			__( 'Post Selection:', 'acf-views' ),
			__( 'PHP Controller field.', 'acf-views' ),
		);

		return join( ' ', $parts );
	}

	protected static function get_field_description(): string {
		$cpt_sentences         = Selection_Cpt_Registrar::get_description_sentences();
		$method_sentences      = self::get_method_description_sentences();
		$description_sentences = array_merge( $cpt_sentences, $method_sentences );

		return implode( ' ', $description_sentences );
	}

	/**
	 * @return string[]
	 */
	protected static function get_method_description_sentences(): array {
		return array(
			__( 'The PHP Controller is a snippet that returns an instance of a class extending Selection_Controller_Base, with the following methods:', 'acf-views' ),
			__( 'get_query_arguments() returns extra WP_Query arguments, which are merged over the ones made from the filters, so a matching key replaces the filter one.', 'acf-views' ),
			__( 'filter_results( array $post_ids ) returns the post IDs to use as the results. It is always called, even when nothing is found, so it can filter the found posts or add fallback ones. It does not affect the pagination.', 'acf-views' ),
			__( 'get_container() returns the DI container defined by the theme, or null. It is available in every method.', 'acf-views' ),
			__( 'get_default_query_arguments() returns the WP_Query arguments the plugin has already made from the filters.', 'acf-views' ),
			__( 'get_page_number() returns the requested page number of the pagination.', 'acf-views' ),
			__( "get_custom_arguments() returns the values passed through the shortcode's custom-arguments attribute. It is empty during saving.", 'acf-views' ),
			__( 'The query preview is the resulting WP_Query arguments of the saved settings, including the ones returned by the PHP Controller.', 'acf-views' ),
			__( 'In the query preview, a value in angle brackets, e.g. <post_id>, is a placeholder for a value known only during a real request.', 'acf-views' ),
		);
	}
}
