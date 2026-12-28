<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Hint;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\Template\Template_Context_Provider;
use WP_Post;

final class Hint_Provider implements Page_Context_Provider, State_Context_Provider {
	const TEMPLATE_CONTEXT = 'template';

	protected Layout_Settings_Storage $layout_settings_storage;
	protected Template_Context_Provider $context_provider;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Layout_Settings_Storage $layout_settings_storage,
		Template_Context_Provider $context_provider,
		Html_Renderer $html_renderer
	) {
		$this->layout_settings_storage = $layout_settings_storage;
		$this->context_provider        = $context_provider;
		$this->html_renderer           = $html_renderer;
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
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		if ( $layout_settings->isLoaded() ) {
			return array(
				self::TEMPLATE_CONTEXT => $this->context_provider->get_ui_context( $layout_settings ),
			);
		}

		return array();
	}

	/**
	 * @return array<string,string> field selector => HTML
	 */
	protected function compose_field_hints(): array {
		$custom_field  = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP );
		$default_field = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP );
		$hint          = Prompt_Hint_Composer::compose_context_hint( self::TEMPLATE_CONTEXT );
		$html          = $this->html_renderer->render_html( $hint );

		// only one of the joined template editors is visible, so both need the hint.
		$custom_selector  = Element_Selector::resolve_field_selector( $custom_field );
		$default_selector = Element_Selector::resolve_field_selector( $default_field );

		return array(
			$custom_selector  => $html,
			$default_selector => $html,
		);
	}
}
