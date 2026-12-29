<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Layout_Preview_Page;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Layout_Preview_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Layout_Settings_Storage $layout_settings_storage;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Layout_Settings_Storage $layout_settings_storage,
		Html_Renderer $html_renderer
	) {
		$this->layout_settings_storage = $layout_settings_storage;
		$this->html_renderer           = $html_renderer;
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
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		if ( $layout_settings->isLoaded() ) {
			return array(
				'#av-layout-preview' => $this->compose_preview_iframe( $layout_settings ),
			);
		}

		return array();
	}

	protected function compose_preview_iframe( Layout_Settings $layout_settings ): string {
		$url   = self::resolve_preview_url( $layout_settings );
		$title = __( 'Layout preview', 'acf-views' );

		$iframe = tag( 'iframe' )
			->attributes(
				array(
					'class' => 'av-layout-preview__frame',
					'src'   => $url,
					'title' => $title,
				)
			);

		return $this->html_renderer->render_html( $iframe );
	}

	protected static function resolve_preview_url( Layout_Settings $layout_settings ): string {
		$unique_id     = $layout_settings->get_unique_id( true );
		$arguments     = Layout_Shortcode_Builder::build_arguments( $layout_settings );
		$url_arguments = array_merge(
			array(
				'name' => $layout_settings->title,
				'id'   => $unique_id,
			),
			$arguments
		);

		return Layout_Preview_Page::build_preview_url( $url_arguments );
	}
}
