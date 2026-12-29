<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Git\Git_Meta_Box;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Api_Interface;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Meta_Box\Layout_Git_Box;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

class Selection_Git_Box extends Git_Meta_Box {

	private Layout_Settings_Storage $layouts_settings_storage;
	private Layout_Git_Box $layouts_git_meta_box;

	public function __construct(
		Selection_Cpt $selection_cpt,
		Settings_Storage $settings,
		Selection_Settings_Storage $cpt_settings_storage,
		Git_Api_Interface $git_api,
		Layout_Settings_Storage $layouts_settings_storage,
		Layout_Git_Box $layouts_git_meta_box,
		Plugin_Meta $plugin_meta,
		Html_Renderer $html_renderer
	) {
		parent::__construct( $selection_cpt, $settings, $cpt_settings_storage, $git_api, $plugin_meta, $html_renderer );

		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->layouts_git_meta_box     = $layouts_git_meta_box;
	}

	protected function push_related_cpt_data_items(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool {
		if ( false === ( $cpt_settings instanceof Post_Selection_Settings ) ) {
			return false;
		}

		if ( ! $cpt_settings->has_template() ) {
			return true;
		}

		$card_data = $cpt_settings;
		$view_data = $this->layouts_settings_storage->get( $card_data->acf_view_id );

		return $this->layouts_git_meta_box->push_cpt_data_with_all_related_items(
			$view_data,
			$repository_id,
			$access_token,
			$is_with_meta_groups
		);
	}
}
