<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets\Runtime\Preview;

use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Script\Interactivity_Loader;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Script\Script_Tag_Provider;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Style_Tag_Provider;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Tailwind\Tailwind_Deduplicator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Asset_Collector;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Loader\Library_Asset_Loader;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Library_Container;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Style\Library_Style_Collector;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the styles (CSS) and the scripts (JS) nodes of a standalone preview page (e.g. for an iframe) from the assets
 * collected while rendering. It's the alternative to the page injection of Front_Asset_Loader.
 * The order is: collect_assets() after the full render (a Layout may include other ones), render_styles(),
 * render_scripts(), reset_assets(), as the real page assets mustn't be mixed with the preview ones.
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Preview_Asset_Renderer {
	private Library_Asset_Loader $library_asset_loader;
	private Library_Container $library_container;
	private Library_Style_Collector $library_style_collector;
	private Interactivity_Loader $interactivity_loader;
	private Cpt_Asset_Collector $assets_collector;
	private Tailwind_Deduplicator $tailwind_deduplicator;
	private Style_Tag_Provider $style_provider;
	private Script_Tag_Provider $script_provider;
	/**
	 * @var string[] The WP script queue before the assets were enqueued.
	 */
	private array $initial_scripts;

	public function __construct(
		Library_Asset_Loader $library_asset_loader,
		Library_Container $library_container,
		Library_Style_Collector $library_style_collector,
		Interactivity_Loader $interactivity_loader,
		Cpt_Asset_Collector $assets_collector,
		Tailwind_Deduplicator $tailwind_deduplicator,
		Style_Tag_Provider $style_provider,
		Script_Tag_Provider $script_provider
	) {
		$this->library_asset_loader    = $library_asset_loader;
		$this->library_container       = $library_container;
		$this->library_style_collector = $library_style_collector;
		$this->interactivity_loader    = $interactivity_loader;
		$this->assets_collector        = $assets_collector;
		$this->tailwind_deduplicator   = $tailwind_deduplicator;
		$this->style_provider          = $style_provider;
		$this->script_provider         = $script_provider;
		$this->initial_scripts         = array();
	}

	public function collect_assets(): void {
		$this->initial_scripts = wp_scripts()->queue;

		$this->library_asset_loader->enqueue_assets();

		if ( $this->assets_collector->is_interactivity_required() ) {
			$this->interactivity_loader->enqueue_module();
		}
	}

	/**
	 * @return Html_Tag[]
	 */
	public function render_styles(): array {
		return $this->style_provider->resolve_tags();
	}

	/**
	 * @return Html_Node[]
	 */
	public function render_scripts(): array {
		$wp_scripts_html = self::get_wp_scripts_html();
		$wp_scripts_node = raw_html( $wp_scripts_html );
		$inline_tags     = $this->script_provider->resolve_tags();

		$wp_nodes = array( $wp_scripts_node );

		return array_merge( $wp_nodes, $inline_tags );
	}

	public function reset_assets(): void {
		$this->assets_collector->reset_assets();
		$this->library_style_collector->reset_styles();
		$this->tailwind_deduplicator->reset_rules();

		$libraries = $this->library_container->get_all();

		foreach ( $libraries as $library ) {
			$library->reset_library();
		}

		$this->reset_wp_queues();
	}

	protected function reset_wp_queues(): void {
		$wp_scripts = wp_scripts();
		$added      = array_diff( $wp_scripts->queue, $this->initial_scripts );
		$queue      = array_diff( $wp_scripts->queue, $added );
		$done       = array_diff( $wp_scripts->done, $added );

		$wp_scripts->queue = array_values( $queue );
		$wp_scripts->done  = array_values( $done );

		if ( function_exists( 'wp_dequeue_script_module' ) ) {
			wp_dequeue_script_module( Interactivity_Loader::MODULE_ID );
		}
	}

	protected static function get_wp_scripts_html(): string {
		$has_script_modules = function_exists( 'wp_script_modules' );

		ob_start();

		wp_scripts()->do_head_items();
		wp_scripts()->do_footer_items();

		if ( $has_script_modules ) {
			self::print_script_modules();
		}

		return (string) ob_get_clean();
	}

	protected static function print_script_modules(): void {
		wp_script_modules()->print_import_map();
		wp_script_modules()->print_enqueued_script_modules();
	}
}
