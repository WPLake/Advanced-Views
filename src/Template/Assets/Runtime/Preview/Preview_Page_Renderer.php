<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets\Runtime\Preview;

use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * Wraps an already rendered markup, together with all the assets collected while rendering it, into a standalone
 * HTML page (e.g. for an iframe). The call must happen after the full render, the assets state is reset afterward.
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Preview_Page_Renderer {
	private Preview_Asset_Renderer $asset_renderer;
	private Html_Renderer $html_renderer;

	public function __construct( Preview_Asset_Renderer $asset_renderer, Html_Renderer $html_renderer ) {
		$this->asset_renderer = $asset_renderer;
		$this->html_renderer  = $html_renderer;
	}

	public function render_page( string $body_html ): string {
		$this->asset_renderer->collect_assets();

		$style_nodes  = $this->asset_renderer->render_styles();
		$script_nodes = $this->asset_renderer->render_scripts();

		$this->asset_renderer->reset_assets();

		$html   = self::compose_page( $style_nodes, $body_html, $script_nodes );
		$markup = $this->html_renderer->render_html( $html );

		return sprintf( '<!DOCTYPE html>%s', $markup );
	}

	/**
	 * @param Html_Node[] $style_nodes
	 * @param Html_Node[] $script_nodes
	 */
	protected static function compose_page( array $style_nodes, string $body_html, array $script_nodes ): Html_Tag {
		$viewport_attributes = array(
			'name'    => 'viewport',
			'content' => 'width=device-width, initial-scale=1',
		);
		$body_raw            = raw_html( $body_html );

		$meta_charset  = tag( 'meta' )
			->attributes( array( 'charset' => 'utf-8' ) );
		$meta_viewport = tag( 'meta' )
			->attributes( $viewport_attributes );
		$head          = tag( 'head' )
			->content(
				$meta_charset,
				$meta_viewport,
				...$style_nodes
			);
		$body          = tag( 'body' )
			->content( $body_raw, ...$script_nodes );

		return tag( 'html' )
			->content( $head, $body );
	}
}
