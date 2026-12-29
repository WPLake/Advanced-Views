<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Tabs;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Git\Git_Tabs;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import\Import_Result;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Api_Interface;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Git_Tabs;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Table\Selection_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;


class Selection_Git_Tabs extends Git_Tabs {
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Layout_Git_Tabs $layouts_git_cpt_table_tabs;

	public function __construct(
		Selection_Cpt_Table $cpt_table,
		Settings_Storage $settings,
		Git_Api_Interface $git_api,
		Post_Selection_Settings $cpt_settings,
		Selection_Settings_Storage $post_selections_settings_storage,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Layout_Git_Tabs $layouts_git_cpt_table_tabs,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Logger $logger,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$settings,
			$git_api,
			$cpt_settings,
			$post_selections_settings_storage,
			$cpt_settings_migrator,
			$provider_cluster,
			$group_porter,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->layouts_git_cpt_table_tabs       = $layouts_git_cpt_table_tabs;
	}

	protected function get_cpt_data( string $unique_id ): Cpt_Settings {
		return 0 === strpos( $unique_id, Layout_Settings::UNIQUE_ID_PREFIX ) ?
			$this->layouts_git_cpt_table_tabs->get_cpt_data( $unique_id ) :
			$this->post_selections_settings_storage->get( $unique_id );
	}

	protected function import_related_cpt_data_items(
		string $repository_id,
		string $repository_access_token,
		string $unique_id
	): Import_Result {
		$card_data = $this->post_selections_settings_storage->get( $unique_id );

		if ( ! $card_data->has_template() ) {
			return new Import_Result();
		}

		return $this->layouts_git_cpt_table_tabs->import_items(
			$repository_id,
			$repository_access_token,
			array( $card_data->acf_view_id )
		);
	}

	protected function get_unique_id_prefix(): string {
		return Post_Selection_Settings::UNIQUE_ID_PREFIX;
	}

	protected function is_layout_item( Cpt_Settings $cpt_settings ): bool {
		return $cpt_settings instanceof Layout_Settings;
	}

	protected function get_title_field_name(): string {
		return Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_TITLE );
	}
}
