<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets\Runtime;

use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Script\Interactivity_Loader;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Script\Script_Renderer;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Style_Renderer;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Asset_Collector;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Loader\Library_Asset_Loader;

defined( 'ABSPATH' ) || exit;

final class Front_Asset_Loader extends Actor_Base implements Actor {
	private Library_Asset_Loader $library_asset_loader;
	private Interactivity_Loader $interactivity_loader;
	private Cpt_Asset_Collector $assets_collector;
	private Style_Renderer $style_renderer;
	private Script_Renderer $script_renderer;

	public function __construct(
		Library_Asset_Loader $library_asset_loader,
		Interactivity_Loader $interactivity_loader,
		Cpt_Asset_Collector $assets_collector,
		Style_Renderer $style_renderer,
		Script_Renderer $script_renderer
	) {
		$this->library_asset_loader = $library_asset_loader;
		$this->interactivity_loader = $interactivity_loader;
		$this->assets_collector     = $assets_collector;
		$this->style_renderer       = $style_renderer;
		$this->script_renderer      = $script_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return ! $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// the enqueue must happen before the footer scripts are printed (priority 20).
		self::add_action( 'wp_footer', array( $this, 'enqueue_file_assets' ) );
		// printing contains ob_get_clean, so must be executed after all other scripts.
		self::add_action( 'wp_footer', array( $this, 'print_inline_assets' ), 9999 );
	}

	public function enqueue_file_assets(): void {
		$this->library_asset_loader->enqueue_assets();

		if ( $this->assets_collector->is_interactivity_required() ) {
			$this->interactivity_loader->enqueue_module();
		}
	}

	public function print_inline_assets(): void {
		// the page is released by the styles, so they go first.
		$this->style_renderer->print_styles();
		$this->script_renderer->print_scripts();
	}
}
