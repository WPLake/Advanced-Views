<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Cpt\Editor\Hint;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\Template\Template_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\Controller_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\CSS_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\JavaScript\JS_UI_Context;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Hint\Prompt_Hint_Composer;
use WP_Post;

final class Hint_Provider implements Page_Context_Provider, State_Context_Provider {
	const TEMPLATE_CONTEXT   = 'template';
	const CONTROLLER_CONTEXT = 'controller';
	const CSS_CONTEXT        = 'css';
	const JAVASCRIPT_CONTEXT = 'javascript';

	protected Layout_Settings_Storage $layout_settings_storage;
	protected Template_UI_Context $context_provider;
	protected Controller_UI_Context $controller_context_provider;
	protected CSS_UI_Context $css_context_provider;
	protected JS_UI_Context $js_context_provider;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Layout_Settings_Storage $layout_settings_storage,
		Template_UI_Context $context_provider,
		Controller_UI_Context $controller_context_provider,
		CSS_UI_Context $css_context_provider,
		JS_UI_Context $js_context_provider,
		Html_Renderer $html_renderer
	) {
		$this->layout_settings_storage = $layout_settings_storage;
		$this->context_provider        = $context_provider;
		$this->html_renderer           = $html_renderer;

		$this->controller_context_provider = $controller_context_provider;
		$this->css_context_provider        = $css_context_provider;
		$this->js_context_provider         = $js_context_provider;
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
				self::TEMPLATE_CONTEXT   => $this->context_provider->get_field_context( $layout_settings ),
				self::CONTROLLER_CONTEXT => $this->controller_context_provider->get_field_context( $layout_settings ),
				self::CSS_CONTEXT        => $this->css_context_provider->get_field_context( $layout_settings ),
				self::JAVASCRIPT_CONTEXT => $this->js_context_provider->get_field_context( $layout_settings ),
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

		// only one of the joined template editors is visible, so both need the hint.
		$custom_selector  = Element_Selector::resolve_field_selector( $custom_field );
		$default_selector = Element_Selector::resolve_field_selector( $default_field );
		$template_hint    = $this->compose_hint_html( self::TEMPLATE_CONTEXT );

		$controller_field    = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_PHP_VARIABLES );
		$controller_selector = Element_Selector::resolve_field_selector( $controller_field );
		$controller_hint     = $this->compose_hint_html( self::CONTROLLER_CONTEXT );

		$css_field    = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CSS_CODE );
		$css_selector = Element_Selector::resolve_field_selector( $css_field );
		$css_hint     = $this->compose_hint_html( self::CSS_CONTEXT );

		$js_field    = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_JS_CODE );
		$js_selector = Element_Selector::resolve_field_selector( $js_field );
		$js_hint     = $this->compose_hint_html( self::JAVASCRIPT_CONTEXT );

		return array(
			$custom_selector     => $template_hint,
			$default_selector    => $template_hint,
			$controller_selector => $controller_hint,
			$css_selector        => $css_hint,
			$js_selector         => $js_hint,
		);
	}

	protected function compose_hint_html( string $context_key ): string {
		$hint = Prompt_Hint_Composer::compose_context_hint( $context_key );

		return $this->html_renderer->render_html( $hint );
	}
}
