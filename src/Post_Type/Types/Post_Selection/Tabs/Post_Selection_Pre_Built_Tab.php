<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Tabs;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import\Import_Result;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import\Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Post_Selection_Pre_Built_Tab extends Pre_Built_Tab {
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Layout_Pre_Built_Tab $layouts_pre_built_tab;

	public function __construct(
		Cpt_Table $cpt_table,
		Selection_Settings_Storage $settings_storage,
		Selection_Settings_Storage $external_settings_storage,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Logger $logger,
		Layout_Pre_Built_Tab $layouts_pre_built_tab,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$settings_storage,
			$external_settings_storage,
			$provider_cluster,
			$group_porter,
			$cpt_settings_migrator,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->post_selections_settings_storage  = $settings_storage;
		$this->layouts_pre_built_tab = $layouts_pre_built_tab;
	}

	protected function get_cpt_data( string $unique_id ): Cpt_Settings {
		return 0 === strpos( $unique_id, Layout_Settings::UNIQUE_ID_PREFIX ) ?
			$this->layouts_pre_built_tab->get_cpt_data( $unique_id ) :
			$this->post_selections_settings_storage->get( $unique_id );
	}

	protected function import_related_cpt_data_items( string $unique_id ): ?Import_Result {
		$card_data = $this->post_selections_settings_storage->get( $unique_id );

		if ( ! $card_data->has_template() ) {
			return null;
		}

		return $this->layouts_pre_built_tab->import_cpt_data_with_all_related_items( $card_data->acf_view_id );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function tab_description_middle_nodes(): array {
		return array(
			__(
				'View for Card along with responsive CSS rules are included.',
				'acf-views'
			),
		);
	}

	protected function is_layout_item( Cpt_Settings $cpt_settings ): bool {
		return $cpt_settings instanceof Layout_Settings;
	}

	protected function get_title_field_name(): string {
		return Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_TITLE );
	}
}
