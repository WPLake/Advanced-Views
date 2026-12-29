<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs;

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
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Overview\Layout_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

class Layout_Git_Tabs extends Git_Tabs {
	private Field_Provider_Cluster $provider_cluster;
	private Layout_Settings_Storage $layouts_settings_storage;

	public function __construct(
		Layout_Cpt_Table $cpt_table,
		Settings_Storage $settings,
		Git_Api_Interface $git_api,
		Layout_Settings $cpt_settings,
		Layout_Settings_Storage $layouts_settings_storage,
		Cpt_Settings_Migrator $cpt_settings_migrator,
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
			$layouts_settings_storage,
			$cpt_settings_migrator,
			$provider_cluster,
			$group_porter,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->provider_cluster         = $provider_cluster;
	}

	protected function get_cpt_data( string $unique_id ): Cpt_Settings {
		// Views tab has only single storage (unlike Card tab).
		return $this->get_cpt_data_storage()->get( $unique_id );
	}

	protected function import_related_cpt_data_items(
		string $repository_id,
		string $repository_access_token,
		string $unique_id
	): Import_Result {
		$view_data               = $this->layouts_settings_storage->get( $unique_id );
		$related_view_unique_ids = $this->provider_cluster->get_related_view_unique_ids( $view_data );

		return $this->import_items(
			$repository_id,
			$repository_access_token,
			$related_view_unique_ids
		);
	}

	protected function get_unique_id_prefix(): string {
		return Layout_Settings::UNIQUE_ID_PREFIX;
	}

	protected function is_layout_item( Cpt_Settings $cpt_settings ): bool {
		return true;
	}

	protected function get_title_field_name(): string {
		return Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TITLE );
	}
}
