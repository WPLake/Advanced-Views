<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Meta_Box;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Git\Git_Meta_Box;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Api_Interface;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

class Layout_Git_Box extends Git_Meta_Box {
	private Field_Provider_Cluster $provider_cluster;
	private Related_Group_Porter $group_porter;
	private Layout_Settings_Storage $layouts_settings_storage;

	public function __construct(
		Layout_Cpt $layout_cpt,
		Settings_Storage $settings,
		Layout_Settings_Storage $layouts_settings_storage,
		Git_Api_Interface $git_api,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Plugin_Meta $plugin_meta,
		Html_Renderer $html_renderer
	) {
		parent::__construct( $layout_cpt, $settings, $layouts_settings_storage, $git_api, $plugin_meta, $html_renderer );

		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->provider_cluster         = $provider_cluster;
		$this->group_porter = $group_porter;
	}

	/**
	 * @return array<string|int, string>
	 */
	protected function get_export_fs_field_values( Cpt_Settings $cpt_settings, bool $is_with_meta_groups ): array {
		$export_fs_field_values = parent::get_export_fs_field_values( $cpt_settings, $is_with_meta_groups );

		if ( false === ( $cpt_settings instanceof Layout_Settings ) ) {
			return $export_fs_field_values;
		}

		if ( $is_with_meta_groups ) {
			$export_fs_field_values = array_merge(
				$export_fs_field_values,
				$this->group_porter->get_related_group_export_files( $cpt_settings )
			);
		}

		return $export_fs_field_values;
	}

	protected function push_related_cpt_data_items(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool {
		if ( false === ( $cpt_settings instanceof Layout_Settings ) ) {
			return false;
		}

		$related_view_unique_ids = $this->provider_cluster->get_related_view_unique_ids( $cpt_settings );

		foreach ( $related_view_unique_ids as $related_view_unique_id ) {
			$related_cpt_data = $this->layouts_settings_storage->get( $related_view_unique_id );

			if ( false === $this->push_cpt_data_with_all_related_items(
				$related_cpt_data,
				$repository_id,
				$access_token,
				$is_with_meta_groups
			) ) {
				return false;
			}
		}

		return true;
	}
}
