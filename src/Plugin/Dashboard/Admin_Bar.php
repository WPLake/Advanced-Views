<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard;

use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Live_Reloader\Live_Reloader_Component;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Integration\Post_Selection_Shortcode;
use WP_Admin_Bar;

defined( 'ABSPATH' ) || exit;

class Admin_Bar extends Actor_Base implements Actor {
	private Layout_Shortcode_Renderer $layout_shortcode;
	private Post_Selection_Shortcode $post_selection_shortcode;
	private Live_Reloader_Component $live_reloader_component;
	private Settings_Storage $settings;

	public function __construct(
		Layout_Shortcode_Renderer $layout_shortcode,
		Post_Selection_Shortcode $post_selection_shortcode,
		Live_Reloader_Component $live_reloader_component,
		Settings_Storage $settings
	) {
		$this->layout_shortcode         = $layout_shortcode;
		$this->post_selection_shortcode = $post_selection_shortcode;
		$this->live_reloader_component  = $live_reloader_component;
		$this->settings                 = $settings;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return ! $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_menu' ), 81 );
	}

	public function add_admin_bar_menu( WP_Admin_Bar $wp_admin_bar ): void {
		if ( ! Avf_User::can_manage() ) {
			return;
		}

		$total_items_count = $this->layout_shortcode->get_rendered_items_count() +
							$this->post_selection_shortcode->get_rendered_items_count();

		$title = __( 'Advanced Views', 'acf-views' );

		// some themes call admin_bar in the header, so we may have no right count yet.
		if ( $total_items_count > 0 ) {
			$items_label = _n( 'item', 'items', $total_items_count, 'acf-views' );
			$title      .= sprintf( ' (%d %s)', $total_items_count, $items_label );
		}

		$is_page_dev_mode_active    = $this->settings->is_page_dev_mode();
		$is_live_reload_mode_active = $this->live_reloader_component->is_active();

		$dev_mode_label         = false === $is_page_dev_mode_active ?
			__( 'Enable on-page Dev Mode', 'acf-views' ) :
			__( 'Disable on-page Dev Mode', 'acf-views' );
		$live_reload_mode_label = false === $is_live_reload_mode_active ?
			__( 'Enable on-page Live Reload', 'acf-views' ) :
			__( 'Disable on-page Live Reload', 'acf-views' );

		$items = array(
			array(
				'id'    => Plugin::PRODUCT_SLUG,
				'title' => $title,
				'href'  => admin_url( sprintf( 'edit.php?post_type=%s', Hard_Layout_Cpt::cpt_name() ) ),
			),
			array(
				'parent' => Plugin::PRODUCT_SLUG,
				'id'     => sprintf( '%s__dev-mode', Plugin::PRODUCT_SLUG ),
				'title'  => $dev_mode_label,
				'href'   => Settings_Storage::get_page_dev_mode_manage_link( false === $is_page_dev_mode_active ),
			),
			array(
				'parent' => Plugin::PRODUCT_SLUG,
				'id'     => sprintf( '%s__live-reload', Plugin::PRODUCT_SLUG ),
				'title'  => $live_reload_mode_label,
				'href'   => $this->live_reloader_component->get_manage_link( false === $is_live_reload_mode_active ),
			),
		);

		foreach ( $items as $item ) {
			$wp_admin_bar->add_menu( $item );
		}
	}
}
