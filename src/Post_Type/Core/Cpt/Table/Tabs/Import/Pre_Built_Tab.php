<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Utils\paginate_array;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
abstract class Pre_Built_Tab extends External_Storage_Tab {
	const NAME              = 'pre_built';
	const KEY_PREFIX        = 'acf-views-pre-built-import-';
	const KEY_RESULT_ITEMS  = self::KEY_PREFIX . 'result-items';
	const KEY_RESULT_GROUPS = self::KEY_PREFIX . 'result-groups';
	const KEY_BATCH_ACTION  = self::KEY_PREFIX . 'items';
	const KEY_SINGLE_ACTION = self::KEY_PREFIX . 'id';

	private Cpt_Settings_Storage $external_cpt_settings_storage;
	/**
	 * Used to avoid potential recursion (if user made the recursion setup)
	 *
	 * @var array<string, bool>
	 */
	private array $pulling_unique_ids;

	public function __construct(
		Cpt_Table $cpt_table,
		Cpt_Settings_Storage $cpt_data_storage,
		Cpt_Settings_Storage $external_cpt_data_storage,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Logger $logger,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$cpt_data_storage,
			$provider_cluster,
			$group_porter,
			$cpt_settings_migrator,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->external_cpt_settings_storage = $external_cpt_data_storage;
		$this->pulling_unique_ids            = array();
	}

	public function import_cpt_data_with_all_related_items(
		string $unique_id
	): ?Import_Result {
		// avoid recursion (only if the user made the recursion setup).
		$is_new_item = ! key_exists( $unique_id, $this->pulling_unique_ids );

		if ( $is_new_item ) {
			return $this->import_new_item( $unique_id );
		}

		return null;
	}

	/**
	 * @return array<string, string> key => label
	 */
	public function get_bulk_actions(): array {
		return array(
			self::KEY_BATCH_ACTION => __( 'Import', 'acf-views' ),
		);
	}

	public function maybe_perform_actions(): void {
		$unique_ids = $this->get_action_unique_ids( self::KEY_SINGLE_ACTION, self::KEY_BATCH_ACTION );
		$ids_count  = count( $unique_ids );
		$can_manage = Avf_User::can_manage();

		$is_requested = $ids_count > 0 && $can_manage;

		if ( $is_requested ) {
			$this->import_items_and_redirect( $unique_ids );
		}
	}

	/**
	 * @return Html_Node[]
	 */
	public function row_title_nodes( Tab_Data $tab_data, Cpt_Settings $cpt_settings ): array {
		$unique_id = $cpt_settings->get_unique_id();
		$nonce     = wp_create_nonce( 'bulk-posts' );
		$url_args  = array(
			self::KEY_SINGLE_ACTION => $unique_id,
			'_wpnonce'              => $nonce,
		);

		$url   = add_query_arg( $url_args );
		$label = __( 'Import', 'acf-views' );

		return $this->row_title_composer->row_title_nodes(
			$cpt_settings->title,
			'import',
			$url,
			$label
		);
	}

	abstract protected function import_related_cpt_data_items( string $unique_id ): ?Import_Result;

	/**
	 * @return Html_Node[]
	 */
	abstract protected function tab_description_middle_nodes(): array;

	/**
	 * @return Html_Node[]
	 */
	protected function tab_description_nodes(): array {
		$read_more_label = __( 'Read more', 'acf-views' );

		$read_more_link = tag( 'a' )
			->attributes(
				array(
					'target' => '_blank',
					'href'   => 'https://wplake.gitbook.io/advanced-views/layouts/features/pre-built-components',
				)
			)
			->content(
				$read_more_label
			);

		return array(
			__( 'Import pre-built components.', 'acf-views' ),
			tag( 'br' ),
			...$this->tab_description_middle_nodes(),
			tag( 'br' ),
			__( 'Hover on the title and click Import.', 'acf-views' ),
			' ',
			$read_more_link,
			'.',
		);
	}

	protected function get_tab(): ?Tab_Data {
		$all_pre_built_items = $this->external_cpt_settings_storage->get_all();
		$items_count         = count( $all_pre_built_items );

		// only if there are items.
		if ( $items_count > 0 ) {
			return $this->create_tab_data( $all_pre_built_items );
		}

		return null;
	}

	/**
	 * @param Cpt_Settings[] $all_pre_built_items
	 */
	protected function create_tab_data( array $all_pre_built_items ): Tab_Data {
		$items_count             = count( $all_pre_built_items );
		$current_pre_built_items = $this->get_page_items( $all_pre_built_items );

		$label        = __( 'Pre-built components', 'acf-views' );
		$description  = $this->tab_description_nodes();
		$bulk_actions = $this->get_bulk_actions();

		$tab_data = new Tab_Data( $this );
		$tab_data->set_name( self::NAME );
		$tab_data->set_label( $label );
		$tab_data->set_description_nodes( $description );
		$tab_data->set_label_in_brackets( (string) $items_count );
		$tab_data->set_bulk_actions( $bulk_actions );
		$tab_data->set_total_items_count( $items_count );
		$tab_data->set_items( $current_pre_built_items );

		return $tab_data;
	}

	/**
	 * @param Cpt_Settings[] $items
	 *
	 * @return Cpt_Settings[]
	 */
	protected function get_page_items( array $items ): array {
		// sort by names asc.
		usort(
			$items,
			fn( Cpt_Settings $a, Cpt_Settings $b ) => strcasecmp( $a->title, $b->title )
		);

		$per_page    = $this->get_pagination_per_page();
		$page_number = $this->get_cpt_table()
			->get_current_page_number();

		/**
		 * @var Cpt_Settings[] $page_items
		 */
		$page_items = paginate_array(
			$items,
			$per_page,
			$page_number
		);

		return $page_items;
	}

	protected function import_new_item( string $unique_id ): ?Import_Result {
		$cpt_data = $this->external_cpt_settings_storage->get( $unique_id );

		if ( $cpt_data->isLoaded() ) {
			return $this->import_loaded_item( $unique_id, $cpt_data );
		}

		$this->get_logger()
			->warning( 'Pre-built item not found', array( 'unique_id' => $unique_id ) );

		return null;
	}

	protected function import_loaded_item( string $unique_id, Cpt_Settings $cpt_data ): ?Import_Result {
		$field_values  = $this->get_import_field_values( $cpt_data );
		$import_result = $this->import_cpt_data( $unique_id, $field_values );

		if ( $import_result instanceof Import_Result ) {
			$this->pulling_unique_ids[ $unique_id ] = true;

			$related_items_import_result = $this->import_related_cpt_data_items( $unique_id );

			unset( $this->pulling_unique_ids[ $unique_id ] );

			if ( $related_items_import_result instanceof Import_Result ) {
				$import_result->merge( $related_items_import_result );
			}
		}

		return $import_result;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_import_field_values( Cpt_Settings $cpt_data ): array {
		$field_values = $this->external_cpt_settings_storage->get_fs_fields()
			->get_data_file_values( $cpt_data );

		$short_unique_id  = $cpt_data->get_unique_id( true );
		$meta_group_files = $this->get_meta_group_file_names();

		$file_store              = $this->external_cpt_settings_storage->get_field_file_store();
		$vendor_meta_groups_data = $file_store->read_fields_from_fs( $short_unique_id, $meta_group_files );

		// read_fields_from_fs() returns mixed (array for data.json)
		// so instead of the standard 'merge' we must use the custom one.
		$field_names = array_keys( $vendor_meta_groups_data );

		foreach ( $field_names as $field_name ) {
			$field_values[ $field_name ] = string( $vendor_meta_groups_data, array( $field_name ) );
		}

		return $field_values;
	}

	/**
	 * @return string[]
	 */
	protected function get_meta_group_file_names(): array {
		$providers         = $this->get_provider_cluster()
			->get_provider_cluster();
		$meta_vendor_names = array_keys( $providers );

		return array_map(
			fn( $meta_vendor_name ) => sprintf( '%s.json', $meta_vendor_name ),
			$meta_vendor_names
		);
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function import_items_and_redirect( array $unique_ids ): void {
		$import_result = new Import_Result();

		foreach ( $unique_ids as $unique_id ) {
			$item_import_result = $this->import_cpt_data_with_all_related_items( $unique_id );

			if ( $item_import_result instanceof Import_Result ) {
				$import_result->merge( $item_import_result );
			}
		}

		$cpt_table   = $this->get_cpt_table();
		$current_tab = $cpt_table->get_current_tab();
		$result_args = $import_result->get_query_string_args( self::KEY_RESULT_ITEMS, self::KEY_RESULT_GROUPS );

		$success_message_url = $cpt_table->get_tab_url( $current_tab, $result_args );

		wp_safe_redirect( $success_message_url );
		exit;
	}
}
