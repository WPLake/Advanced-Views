<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\V_2;

defined( 'ABSPATH' ) || exit;

use WP_Post;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Exception;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;

final class Migration_2_4_0 extends Version_Migration_Base {
	private Layout_Save_Actions $layouts_cpt_save_actions;
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;

	public function __construct( Logger $logger, Layout_Save_Actions $layouts_cpt_save_actions, Layout_Settings_Storage $layouts_settings_storage, Selection_Settings_Storage $post_selections_settings_storage ) {
		parent::__construct( $logger );

		$this->layouts_cpt_save_actions         = $layouts_cpt_save_actions;
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
	}

	public static function introduced_version(): string {
		return '2.4.0';
	}

	public function migrate_previous_version(): void {
		self::add_action(
			'acf/init',
			fn() => $this->migrate_items()
		);
	}

	protected function migrate_items(): void {
		$this->disable_web_components_for_existing_views_and_cards();

		// add acf-views-masonry CSS to the Views' CSS.
		$this->layouts_cpt_save_actions->perform_save_actions_on_all_posts();

		$this->setup_light_box_simple_from_old_checkbox();
	}

	/**
	 * @throws Exception
	 */
	protected function disable_web_components_for_existing_views_and_cards(): void {
		$cpt_posts = $this->get_all_cpt_posts();

		foreach ( $cpt_posts as $cpt_post ) {
			$storage  = $this->resolve_storage( $cpt_post );
			$cpt_data = $storage->get( $cpt_post->post_name );

			$cpt_data->is_without_web_component = true;

			$storage->save( $cpt_data );
		}
	}

	protected function setup_light_box_simple_from_old_checkbox(): void {
		$views = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();

		foreach ( $views as $view ) {
			$view_data      = $this->layouts_settings_storage->get( $view->post_name );
			$is_with_change = self::set_simple_light_box_type( $view_data );

			if ( $is_with_change ) {
				$this->layouts_settings_storage->save( $view_data );
			}
		}
	}

	/**
	 * @return WP_Post[] the posts of both Layouts and Post Selections
	 */
	protected function get_all_cpt_posts(): array {
		$layout_posts    = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();
		$selection_posts = $this->post_selections_settings_storage->get_item_index()
			->get_all_posts();

		return array_merge( $layout_posts, $selection_posts );
	}

	protected function resolve_storage( WP_Post $post ): Cpt_Settings_Storage {
		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();

		return $layout_cpt_name === $post->post_type ?
			$this->layouts_settings_storage :
			$this->post_selections_settings_storage;
	}

	protected static function set_simple_light_box_type( Layout_Settings $layout_settings ): bool {
		$is_with_change = false;

		foreach ( $layout_settings->items as $item ) {
			foreach ( $item->repeater_fields as $repeater_field ) {
				if ( $repeater_field->gallery_with_light_box ) {
					$repeater_field->lightbox_type = 'simple';
					$is_with_change                = true;
				}
			}

			if ( $item->field->gallery_with_light_box ) {
				$item->field->lightbox_type = 'simple';
				$is_with_change = true;
			}
		}

		return $is_with_change;
	}
}
