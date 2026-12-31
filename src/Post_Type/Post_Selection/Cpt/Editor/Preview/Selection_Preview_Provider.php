<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Preview;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Preview\Selection_Results_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Query_Preview_Composer;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Selection_Preview_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Selection_Settings_Storage $selection_settings_storage;
	protected Selection_Results_Renderer $results_renderer;
	protected Query_Preview_Composer $query_preview_composer;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Selection_Settings_Storage $selection_settings_storage,
		Selection_Results_Renderer $results_renderer,
		Query_Preview_Composer $query_preview_composer,
		Html_Renderer $html_renderer
	) {
		$this->selection_settings_storage = $selection_settings_storage;
		$this->results_renderer            = $results_renderer;
		$this->query_preview_composer     = $query_preview_composer;
		$this->html_renderer              = $html_renderer;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'lazyFields' => $this->compose_lazy_fields( $post ),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		return array(
			'lazyFields' => $this->compose_lazy_fields( $post ),
		);
	}

	/**
	 * @return array<string,string> selector => HTML
	 */
	protected function compose_lazy_fields( WP_Post $post ): array {
		$selection_settings = $this->selection_settings_storage->get( $post->post_name );

		if ( $selection_settings->isLoaded() ) {
			return $this->compose_field_values( $selection_settings );
		}

		return array();
	}

	/**
	 * @return array<string,string> selector => HTML
	 */
	protected function compose_field_values( Post_Selection_Settings $selection_settings ): array {
		$results_selector = self::resolve_field_selector( Post_Selection_Settings::FIELD_PREVIEW_RESULTS );
		$query_selector   = self::resolve_field_selector( Post_Selection_Settings::FIELD_QUERY_PREVIEW );
		$query_preview    = $this->query_preview_composer->compose_editor_preview( $selection_settings );

		return array(
			$results_selector => $this->results_renderer->render_results( $selection_settings ),
			$query_selector   => $this->render_query_preview( $query_preview ),
		);
	}

	protected function render_query_preview( string $query_preview ): string {
		$styles     = array(
			'max-height' => '300px',
			'overflow'   => 'auto',
		);
		$attributes = array( 'style' => $styles );

		$preview = tag( 'pre' )
			->attributes( $attributes )
			->content( $query_preview );

		return $this->html_renderer->render_html( $preview );
	}

	protected static function resolve_field_selector( string $field ): string {
		$field_name = Post_Selection_Settings::getAcfFieldName( $field );

		return Element_Selector::resolve_input_selector( $field_name );
	}
}
