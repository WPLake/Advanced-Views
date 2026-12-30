<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;

/**
 * Item-picking logic shared by every editor integration -
 * one instance per CPT, owning its "refresh items" REST route.
 */
final class Cpt_Item_Picker extends Actor_Base implements Actor {
	// one route template for every CPT - each instance's actual endpoint is this suffixed with its own cpt_name(),
	// so Layout's and Selection's registrations never collide despite sharing the same constant.
	const REST_ROUTE_PREFIX = 'cpt-item-picker';

	private Cpt_Settings_Storage $settings_storage;
	private Public_Cpt $cpt;

	public function __construct( Cpt_Settings_Storage $settings_storage, Public_Cpt $cpt ) {
		$this->settings_storage = $settings_storage;
		$this->cpt              = $cpt;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'rest_api_init', array( $this, 'register_rest_route' ) );
	}

	public function register_rest_route(): void {
		$route_name = $this->get_route_name();

		$route_args = array(
			'methods'             => 'GET',
			'permission_callback' => fn(): bool => Cpt_Integration_Category::can_user_manage(),
			/**
			 * @return array<string,array{title:string,editUrl:string}>
			 */
			'callback'            => fn(): array => $this->get_items(),
		);

		register_rest_route(
			Plugin::REST_NAMESPACE,
			$route_name,
			$route_args
		);
	}

	/**
	 * The single choke point for every caller (REST callback, get_js_data(), Cpt_Elementor_Widget::add_item_control())
	 * - guarded here so none of them can end up exposing item titles/edit URLs by forgetting their own check.
	 *
	 * @return array<string,string>
	 */
	public function get_flat_items(): array {
		$post_ids = $this->settings_storage->get_item_index()
			->get_post_ids();
		$list     = array();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$list[ $unique_id ] = $this->settings_storage->get( $unique_id )->title;
		}

		return $list;
	}

	/**
	 * Extends get_flat_items() by adding a resolved editUrl.
	 *
	 * @return array<string,array{title:string,editUrl:string}>
	 */
	public function get_items(): array {
		$flat_items = $this->get_flat_items();
		$list       = array();

		foreach ( $flat_items as $unique_id => $title ) {
			$edit_url = $this->settings_storage->get( $unique_id )
				->get_edit_post_link( 'raw' );

			$list[ $unique_id ] = array(
				'title'   => $title,
				'editUrl' => $edit_url,
			);
		}

		return $list;
	}

	/**
	 * Picker data used in the cptItemPicker.ts
	 *
	 * @return array<string,mixed>
	 */
	public function get_public_js_data(): array {
		$can_user_manage = Cpt_Integration_Category::can_user_manage();
		$items           = $this->get_items();
		$actions_data    = $can_user_manage ?
			$this->get_actions_js_data() :
			array();

		return array(
			'items'     => $items,
			'canManage' => $can_user_manage,
			'actions'   => $actions_data,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_actions_js_data(): array {
		$cpt_name     = $this->cpt->cpt_name();
		$new_item_url = sprintf( 'post-new.php?post_type=%s', $cpt_name );

		$route_name = $this->get_route_name();

		return array(
			'newItemUrl'   => admin_url( $new_item_url ),
			'itemsRestUrl' => sprintf(
				'/%s/%s',
				Plugin::REST_NAMESPACE,
				$route_name
			),
			'itemLabel'    => $this->cpt->labels()
				->singular_name(),
		);
	}

	protected function get_route_name(): string {
		$cpt_name = $this->cpt->cpt_name();

		return sprintf( '%s/%s', self::REST_ROUTE_PREFIX, $cpt_name );
	}
}
