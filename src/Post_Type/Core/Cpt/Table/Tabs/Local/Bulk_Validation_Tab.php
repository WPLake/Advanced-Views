<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Fs_Only_Item_Finder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Cpt_Table_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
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
		$post_ids                           = $this->cpt_settings_storage->get_item_index()
			->get_post_ids();
		$unique_ids                         = array_keys( $post_ids );
		$cpt_data_items_with_wrong_template = array();

		foreach ( $unique_ids as $unique_id ) {
			$cpt_data          = $this->cpt_settings_storage->get( $unique_id );
			$is_template_wrong = $this->is_template_wrong( $unique_id );
			$is_reported       = $is_template_wrong &&
				self::is_title_matching( $cpt_data->title, $search_value );

			if ( $is_reported ) {
				$cpt_data_items_with_wrong_template[] = $cpt_data;
			}
		}

		return $cpt_data_items_with_wrong_template;
	}

	protected function get_tab(): ?Tab_Data {
		$cpt_table     = $this->get_cpt_table();
		$current_tab   = $cpt_table->get_current_tab();
		$is_tab_active = self::NAME === $current_tab;
		$search_value  = $cpt_table->get_current_search_value();

		$items = $is_tab_active ?
			$this->get_items_with_wrong_template( $search_value ) :
			array();

		$label       = __( 'Bulk validation', 'acf-views' );
		$description = __(
			'Bulk validation - Used to validate the template of all existing items and displays items that have failed validation.',
			'acf-views'
		);
		// some items can be FS-only, so show the sync action too.
		$bulk_actions = $this->fs_only_tab->get_bulk_actions();
		$items_count  = count( $items );

		$tab_data = new Tab_Data( $this );
		$tab_data->set_name( self::NAME );
		$tab_data->set_label( $label );
		$tab_data->set_description_nodes( array( $description ) );
		$tab_data->set_bulk_actions( $bulk_actions );
		$tab_data->set_total_items_count( $items_count );

		$page_number     = $cpt_table->get_current_page_number();
		$per_page        = $this->get_pagination_per_page();
		$pagination_from = ( $page_number - 1 ) * $per_page;

		if ( $items_count > $pagination_from ) {
			$page_items = self::get_page_items( $items, $pagination_from, $per_page );

			$tab_data->set_items( $page_items );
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
		$unique_id  = $cpt_settings->get_unique_id();
		$is_fs_only = Fs_Only_Item_Finder::is_fs_only_item( $this->cpt_settings_storage, $unique_id );

		if ( $is_fs_only ) {
			return $this->fs_only_tab->row_title_nodes( $tab_data, $cpt_settings );
		}

		return $this->compose_item_title_nodes( $cpt_settings );
	}

	protected function is_template_wrong( string $unique_id ): bool {
		$instance         = $this->make_validation_instance( $unique_id );
		$validation_error = $instance->get_markup_validation_error();

		return strlen( $validation_error ) > 0;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_title_nodes( Cpt_Settings $cpt_settings ): array {
		$edit_post_link  = $cpt_settings->get_edit_post_link();
		$link_attributes = array(
			'class' => 'row-title',
			'href'  => $edit_post_link,
		);
		$title_link      = tag( 'a' )
			->attributes( $link_attributes )
			->content( $cpt_settings->title );
		$title_tags      = tag( 'strong' )
			->content( $title_link );
		$edit_label      = __( 'Edit', 'acf-views' );

		return $this->row_title_composer->title_and_action_nodes(
			$title_tags,
			'edit',
			$edit_post_link,
			$edit_label
		);
	}

	protected static function is_title_matching( string $title, string $search_value ): bool {
		if ( strlen( $search_value ) > 0 ) {
			$position = stripos( $title, $search_value );

			return is_int( $position );
		}

		return true;
	}

	/**
	 * @param Cpt_Settings[] $items
	 *
	 * @return Cpt_Settings[]
	 */
	protected static function get_page_items( array $items, int $pagination_from, int $per_page ): array {
		$items_count = count( $items );
		$length      = $pagination_from + $per_page < $items_count ?
			$per_page :
			$items_count - $pagination_from;

		return array_slice(
			$items,
			$pagination_from,
			$length
		);
	}
}
