<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs;

defined( 'ABSPATH' ) || exit;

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
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Layout_Pre_Built_Tab extends Pre_Built_Tab {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Field_Provider_Cluster $provider_cluster;

	public function __construct(
		Cpt_Table $cpt_table,
		Layout_Settings_Storage $views_data_storage,
		Layout_Settings_Storage $external_views_data_storage,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Logger $logger,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$views_data_storage,
			$external_views_data_storage,
			$provider_cluster,
			$group_porter,
			$cpt_settings_migrator,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->layouts_settings_storage = $views_data_storage;
		$this->provider_cluster       = $provider_cluster;
	}
	protected function import_related_cpt_data_items( string $unique_id ): ?Import_Result {
		$view_data = $this->layouts_settings_storage->get( $unique_id );

		$related_view_unique_ids = $this->provider_cluster->get_related_view_unique_ids( $view_data );

		$this->get_logger()->debug(
			'importing related items',
			array(
				'unique_id'               => $unique_id,
				'related_view_unique_ids' => $related_view_unique_ids,
			)
		);

		$import_result = new Import_Result();

		foreach ( $related_view_unique_ids as $related_view_unique_id ) {
			$related_view_import_result = $this->import_cpt_data_with_all_related_items( $related_view_unique_id );

			if ( null === $related_view_import_result ) {
				$this->get_logger()->warning(
					'import: fail to import related item',
					array(
						'related_view_unique_id' => $related_view_unique_id,
					)
				);
				continue;
			}

			$import_result->merge( $related_view_import_result );
		}

		return $import_result;
	}

	protected function get_cpt_data( string $unique_id ): Cpt_Settings {
		// Views tab has only single storage (unlike Card tab).
		return $this->get_cpt_data_storage()->get( $unique_id );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function tab_description_middle_nodes(): array {
		return array(
			__(
				'Meta Fields and their Field Groups along with responsive CSS rules are included.',
				'acf-views'
			),
		);
	}

	protected function is_layout_item( Cpt_Settings $cpt_settings ): bool {
		return true;
	}

	protected function get_title_field_name(): string {
		return Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TITLE );
	}
}
