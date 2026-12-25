<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Cpt_Table_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
abstract class Bulk_Validation_Tab extends Cpt_Table_Tab {
	const NAME = 'bulk_validation';

	private Cpt_Settings_Storage $cpt_settings_storage;
	private Fs_Only_Tab $fs_only_tab;

	public function __construct(
		Cpt_Table $cpt_table,
		Cpt_Settings_Storage $cpt_settings_storage,
		Fs_Only_Tab $fs_only_tab,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct( $cpt_table, $row_title_composer );

		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->fs_only_tab          = $fs_only_tab;
	}

	abstract protected function make_validation_instance( string $unique_id ): Instance;

	/**
	 * @return Cpt_Settings[]
	 */
	protected function get_items_with_wrong_template( string $search_value ): array {
		$cpt_data_items_with_wrong_template = array();

		foreach ( $this->cpt_settings_storage->get_db_management()->get_post_ids() as $unique_id => $post_id ) {
			$cpt_data = $this->cpt_settings_storage->get( $unique_id );

			$instance = $this->make_validation_instance( $unique_id );

			if ( '' === $instance->get_markup_validation_error() ) {
				continue;
			}

			if ( '' !== $search_value &&
				false === stripos( $cpt_data->title, $search_value ) ) {
				continue;
			}

			$cpt_data_items_with_wrong_template[] = $cpt_data;
		}

		return $cpt_data_items_with_wrong_template;
	}

	protected function get_tab(): ?Tab_Data {
		$is_tab_active = self::NAME === $this->get_cpt_table()->get_current_tab();

		$items = $is_tab_active ?
			$this->get_items_with_wrong_template( $this->get_cpt_table()->get_current_search_value() ) :
			array();

		$tab_data = new Tab_Data( $this );
		$tab_data->set_name( self::NAME );
		$tab_data->set_label( __( 'Bulk validation', 'acf-views' ) );
		$description = __(
			'Bulk validation - Used to validate the template of all existing items and displays items that have failed validation.',
			'acf-views'
		);

		$tab_data->set_description_nodes( array( $description ) );
		// some items can be FS-only, so show the sync action too.
		$tab_data->set_bulk_actions( $this->fs_only_tab->get_bulk_actions() );
		$tab_data->set_total_items_count( count( $items ) );

		$pagination_from   = ( $this->get_cpt_table()->get_current_page_number() - 1 ) * $this->get_pagination_per_page();
		$pagination_length = $this->get_pagination_per_page();

		if ( $tab_data->get_total_items_count() > $pagination_from ) {
			$pagination_length = $pagination_from + $pagination_length < $tab_data->get_total_items_count() ?
				$pagination_length :
				$tab_data->get_total_items_count() - $pagination_from;
			$tab_data->set_items( array_slice( $items, $pagination_from, $pagination_length ) );
		}

		return $tab_data;
	}

	public function maybe_perform_actions(): void {
		$this->fs_only_tab->maybe_perform_actions();
	}

	public function maybe_show_action_result_message(): void {
		// nothing to do here.
	}

	/**
	 * @return Html_Node[]
	 */
	public function row_title_nodes( Tab_Data $tab_data, Cpt_Settings $cpt_settings ): array {
		if ( $this->cpt_settings_storage->is_fs_only_item( $cpt_settings->get_unique_id() ) ) {
			return $this->fs_only_tab->row_title_nodes( $tab_data, $cpt_settings );
		}

		$edit_post_link = $cpt_settings->get_edit_post_link();
		$title_tags     = tag( 'strong' )
			->content(
				tag( 'a' )
					->attributes(
						array(
							'class' => 'row-title',
							'href'  => $edit_post_link,
						)
					)
					->content(
						$cpt_settings->title
					)
			);

		return $this->row_title_composer->title_and_action_nodes(
			$title_tags,
			'edit',
			$edit_post_link,
			__( 'Edit', 'acf-views' )
		);
	}
}
