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
use WP_Post;

final class Selection_Preview_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Selection_Settings_Storage $selection_settings_storage;
	protected Selection_Results_Renderer $results_renderer;

	public function __construct(
		Selection_Settings_Storage $selection_settings_storage,
		Selection_Results_Renderer $results_renderer
	) {
		$this->selection_settings_storage = $selection_settings_storage;
		$this->results_renderer           = $results_renderer;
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
		$field_name       = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_PREVIEW_RESULTS );
		$results_selector = Element_Selector::resolve_input_selector( $field_name );

		return array(
			$results_selector => $this->results_renderer->render_results( $selection_settings ),
		);
	}
}
