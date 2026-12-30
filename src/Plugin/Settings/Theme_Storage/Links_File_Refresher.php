<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Item_Refresher;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Rewrites the theme storage links of all the items, once the site URL has changed.
 */
final class Links_File_Refresher extends Actor_Base implements Actor {
	private Settings_Storage $settings;
	private Item_Refresher $item_refresher;
	/**
	 * @var Cpt_Settings_Storage[]
	 */
	private array $storages;

	/**
	 * @param Cpt_Settings_Storage[] $storages
	 */
	public function __construct( Settings_Storage $settings, Item_Refresher $item_refresher, array $storages ) {
		$this->settings       = $settings;
		$this->item_refresher = $item_refresher;
		$this->storages       = $storages;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();

		$is_layout_list    = $route_detector->is_cpt_admin_route( $layout_cpt_name, Route_Detector::CPT_LIST );
		$is_selection_list = $route_detector->is_cpt_admin_route( $selection_cpt_name, Route_Detector::CPT_LIST );

		return $is_layout_list || $is_selection_list;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'admin_init', array( $this, 'refresh_on_site_url_change' ) );
	}

	public function refresh_on_site_url_change(): void {
		$site_url   = get_site_url();
		$is_changed = $this->settings->get_site_url() !== $site_url;

		if ( $is_changed ) {
			$this->refresh_links();

			$this->settings->set_site_url( $site_url );
			$this->settings->save();
		}
	}

	protected function refresh_links(): void {
		foreach ( $this->storages as $storage ) {
			$theme_store = $storage->get_theme_store();

			if ( $theme_store->is_active() ) {
				$this->item_refresher->rewrite_links_md_for_all_items( $storage );
			}
		}
	}
}
