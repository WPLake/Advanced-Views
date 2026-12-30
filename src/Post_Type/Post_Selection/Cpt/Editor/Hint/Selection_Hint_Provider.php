<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Hint;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Hint\Prompt_Hint_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;

final class Selection_Hint_Provider implements Page_Context_Provider, State_Context_Provider {
	const CONTROLLER_CONTEXT = 'controller';

	protected Selection_Settings_Storage $selection_settings_storage;
	protected Controller_Context_Composer $controller_context_provider;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Selection_Settings_Storage $selection_settings_storage,
		Controller_Context_Composer $controller_context_provider,
		Html_Renderer $html_renderer
	) {
		$this->selection_settings_storage  = $selection_settings_storage;
		$this->controller_context_provider = $controller_context_provider;
		$this->html_renderer               = $html_renderer;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'contexts'   => $this->compose_contexts( $post ),
			'fieldHints' => $this->compose_field_hints(),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		return array(
			'contexts' => $this->compose_contexts( $post ),
		);
	}

	/**
	 * @return array<string,array<string,mixed>> link key => context
	 */
	protected function compose_contexts( WP_Post $post ): array {
		$selection_settings = $this->selection_settings_storage->get( $post->post_name );

		if ( $selection_settings->isLoaded() ) {
			return array(
				self::CONTROLLER_CONTEXT => $this->controller_context_provider->get_field_context( $selection_settings ),
			);
		}

		return array();
	}

	/**
	 * @return array<string,string> field selector => HTML
	 */
	protected function compose_field_hints(): array {
		$controller_field    = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_EXTRA_QUERY_ARGUMENTS );
		$controller_selector = Element_Selector::resolve_field_selector( $controller_field );

		$hint            = Prompt_Hint_Composer::compose_context_hint( self::CONTROLLER_CONTEXT );
		$controller_hint = $this->html_renderer->render_html( $hint );

		return array(
			$controller_selector => $controller_hint,
		);
	}
}
