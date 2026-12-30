<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use WP_Screen;

defined( 'ABSPATH' ) || exit;

class Admin_Assets extends Actor_Base implements Actor {
	private Asset_Resolver $asset_resolver;

	public function __construct( Asset_Resolver $asset_resolver ) {
		$this->asset_resolver = $asset_resolver;
	}

	public static function resolve_item_script_handle(): string {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();

		return sprintf( '%s_cpt-item', $plugin_prefix );
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		self::add_action( 'enqueue_block_assets', array( $this, 'enqueue_editor_styles' ) );
	}

	public function enqueue_admin_scripts(): void {
		$current_screen = get_current_screen();

		$is_target_screen = self::is_target_screen();
		$is_target        = $current_screen instanceof WP_Screen &&
			$is_target_screen;

		if ( $is_target ) {
			$this->enqueue_admin_assets( $current_screen->base );
		}
	}

	public function enqueue_editor_styles(): void {
		if ( self::is_target_screen() ) {
			$this->enqueue_editor_style();
		}
	}

	protected function enqueue_editor_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$style_handle  = sprintf( '%s_editor', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/editor.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$style_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_code_editor(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$ace_handle    = sprintf( '%s_ace', $plugin_prefix );
		$ace_url       = $this->asset_resolver->get_asset_url( 'js/admin/code-editor/ace.js' );
		$version       = $this->asset_resolver->get_version();
		$script_args   = array(
			'in_footer' => true,
		);

		wp_enqueue_script(
			$ace_handle,
			$ace_url,
			array(),
			$version,
			$script_args
		);

		$extensions = array(
			'ext-beautify',
			'ext-language_tools',
			'ext-linking',
		);

		foreach ( $extensions as $extension ) {
			$extension_handle = sprintf( '%s_ace-%s', $plugin_prefix, $extension );
			$extension_path   = sprintf( 'js/admin/code-editor/%s.js', $extension );
			$extension_url    = $this->asset_resolver->get_asset_url( $extension_path );

			wp_enqueue_script(
				$extension_handle,
				$extension_url,
				array( $ace_handle ),
				$version,
				$script_args
			);
		}
	}

	protected function get_cpt_item_js_file_url(): string {
		return $this->asset_resolver->get_asset_url( 'js/admin/cpt-item.min.js' );
	}

	protected function enqueue_admin_assets( string $current_base ): void {
		$this->enqueue_screen_assets( $current_base );

		$plugin_prefix      = Hard_Layout_Cpt::cpt_name();
		$plugin_page_begins = sprintf( '%s_page_', $plugin_prefix );
		$is_plugin_page     = 0 === strpos( $current_base, $plugin_page_begins );

		// 'dashboard' for all the custom pages (but not for edit/add pages)
		if ( $is_plugin_page ) {
			$this->enqueue_dashboard_style();
		}

		// plugin-header for all the pages without exception.
		$this->enqueue_common_style();
	}

	protected function enqueue_screen_assets( string $current_base ): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$tools_base    = sprintf( '%s_page_avf-tools', $plugin_prefix );
		$settings_base = sprintf( '%s_page_avf-settings', $plugin_prefix );

		$enqueuers = array(
			// add, edit pages.
			'post'         => fn() => $this->enqueue_cpt_item_assets(),
			// 'edit' means 'list page'
			'edit'         => fn() => $this->enqueue_list_page_style(),
			$tools_base    => fn() => $this->enqueue_tools_style(),
			$settings_base => fn() => $this->enqueue_tools_style(),
		);

		if ( key_exists( $current_base, $enqueuers ) ) {
			$enqueuers[ $current_base ]();
		}
	}

	protected function enqueue_dashboard_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$style_handle  = sprintf( '%s_page', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/dashboard.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$style_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_common_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$style_handle  = sprintf( '%s_common', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/common.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$style_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_list_page_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$style_handle  = sprintf( '%s_list-page', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/list-page.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$style_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_tools_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$style_handle  = sprintf( '%s_tools', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/tools.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$style_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_cpt_item_assets(): void {
		$this->enqueue_code_editor();
		$this->enqueue_cpt_item_style();
		$this->enqueue_cpt_item_script();
	}

	protected function enqueue_cpt_item_style(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$item_handle   = sprintf( '%s_cpt-item', $plugin_prefix );
		$style_url     = $this->asset_resolver->get_asset_url( 'css/admin/cpt-item.min.css' );
		$version       = $this->asset_resolver->get_version();

		wp_enqueue_style(
			$item_handle,
			$style_url,
			array(),
			$version
		);
	}

	protected function enqueue_cpt_item_script(): void {
		$plugin_prefix = Hard_Layout_Cpt::cpt_name();
		$item_handle   = self::resolve_item_script_handle();
		$ace_handle    = sprintf( '%s_ace', $plugin_prefix );
		$script_url    = $this->get_cpt_item_js_file_url();
		$version       = $this->asset_resolver->get_version();
		$script_args   = array(
			// in footer, so if we need to include others, like 'ace.js' we can include in header.
			'in_footer' => true,
		);
		// jquery is necessary for select2 events; make sure acf and ACE editor are loaded.
		$script_deps = array(
			'jquery',
			'acf-input',
			$ace_handle,
			'wp-api-fetch',
		);

		wp_enqueue_script(
			$item_handle,
			$script_url,
			$script_deps,
			$version,
			$script_args
		);
	}

	protected static function is_target_screen(): bool {
		// can be missing, when called via Rest API by SiteGround_Optimizer in the 'enqueue_block_assets' hook.
		$current_screen = function_exists( 'get_current_screen' ) ?
			get_current_screen() :
			null;

		if ( $current_screen instanceof WP_Screen ) {
			return self::is_cpt_screen( $current_screen );
		}

		return false;
	}

	protected static function is_cpt_screen( WP_Screen $screen ): bool {
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();
		$target_cpts        = array(
			$layout_cpt_name,
			$selection_cpt_name,
		);

		$is_target_id        = in_array( $screen->id, $target_cpts, true );
		$is_target_post_type = in_array( $screen->post_type, $target_cpts, true );
		$is_cpt_screen       = $is_target_id ||
			$is_target_post_type;

		return $is_cpt_screen;
	}
}
