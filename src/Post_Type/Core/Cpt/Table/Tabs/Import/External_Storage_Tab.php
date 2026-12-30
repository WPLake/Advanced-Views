<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Cpt_Table_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

abstract class External_Storage_Tab extends Cpt_Table_Tab {

	const KEY_RESULT_ITEMS  = '';
	const KEY_RESULT_GROUPS = '';

	private Cpt_Settings_Storage $cpt_settings_storage;
	private Field_Provider_Cluster $provider_cluster;
	private Related_Group_Porter $group_porter;
	private Cpt_Settings_Migrator $cpt_settings_migrator;
	private Logger $logger;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Cpt_Table $cpt_table,
		Cpt_Settings_Storage $cpt_settings_storage,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Logger $logger,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct( $cpt_table, $row_title_composer );

		$this->cpt_settings_storage  = $cpt_settings_storage;
		$this->provider_cluster      = $provider_cluster;
		$this->group_porter          = $group_porter;
		$this->cpt_settings_migrator = $cpt_settings_migrator;
		$this->logger                = $logger;
		$this->html_renderer         = $html_renderer;
	}

	public function maybe_show_action_result_message(): void {
		$this->maybe_show_import_result_message();
	}

	abstract protected function get_cpt_data( string $unique_id ): Cpt_Settings;

	abstract protected function is_layout_item( Cpt_Settings $cpt_settings ): bool;

	abstract protected function get_title_field_name(): string;

	/**
	 * @param array<string,string> $field_values
	 */
	protected function import_cpt_data( string $unique_id, array $field_values ): ?Import_Result {
		$data_json = self::decode_data_json( $field_values );

		if ( is_array( $data_json ) ) {
			return $this->import_data_json(
				$unique_id,
				$field_values,
				$data_json
			);
		}

		$this->log_skipped_import( 'Import CPT Data skipped: invalid data.json file', $unique_id );

		return null;
	}

	/**
	 * @param array<string,string> $field_values
	 * @param string[]             $data_json
	 */
	protected function import_data_json( string $unique_id, array $field_values, array $data_json ): ?Import_Result {
		// get the item, maybe it already exists (then we'll override it), insert if missing.
		$cpt_data = $this->resolve_import_item( $unique_id, $data_json );

		if ( $cpt_data instanceof Cpt_Settings ) {
			unset( $field_values[ Fs_Fields::DATA_JSON ] );

			return $this->import_into_item(
				$cpt_data,
				$unique_id,
				$field_values,
				$data_json
			);
		}

		$this->log_skipped_import( 'Import CPT Data skipped: fail to insert a post', $unique_id );

		return null;
	}

	/**
	 * @param string[] $data_json
	 */
	protected function resolve_import_item( string $unique_id, array $data_json ): ?Cpt_Settings {
		$cpt_data = $this->cpt_settings_storage->get( $unique_id );

		if ( $cpt_data->isLoaded() ) {
			return $cpt_data;
		}

		$title_field_name = $this->get_title_field_name();
		$title            = string( $data_json, $title_field_name );

		return $this->cpt_settings_storage->create_new(
			'publish',
			$title,
			null,
			$unique_id
		);
	}

	/**
	 * @param array<string,string> $field_values
	 * @param string[]             $data_json
	 */
	protected function import_into_item(
		Cpt_Settings $cpt_data,
		string $unique_id,
		array $field_values,
		array $data_json
	): Import_Result {
		$this->load_import_values(
			$cpt_data,
			$field_values,
			$data_json
		);

		// perform upgrades (if items were created with the old plugin version).
		$this->cpt_settings_migrator->migrate_cpt_settings( $cpt_data );
		$this->cpt_settings_storage->save( $cpt_data );

		$import_result = $this->create_import_result( $unique_id, $field_values );

		$this->logger->debug(
			'Import CPT Data done',
			array( 'unique_id' => $unique_id )
		);

		return $import_result;
	}

	/**
	 * @param array<string,string> $field_values
	 * @param string[]             $data_json
	 */
	protected function load_import_values( Cpt_Settings $cpt_data, array $field_values, array $data_json ): void {
		// It also overrides the unique id if the instance is just made, that's right as the id is kept the same.
		$post_id = $cpt_data->get_post_id();

		$cpt_data->load(
			$post_id,
			'',
			$data_json
		);

		$fs_fields = $this->cpt_settings_storage->get_fs_fields();

		foreach ( $field_values as $file_field => $value ) {
			$fs_fields->set_fs_field(
				$cpt_data,
				$file_field,
				$value
			);
		}

		$fs_fields->set_fallback_fs_fields(
			$cpt_data,
			$field_values,
			$data_json
		);
	}

	/**
	 * Imports the related meta groups too (if present).
	 *
	 * @param array<string,string> $field_values
	 */
	protected function create_import_result( string $unique_id, array $field_values ): Import_Result {
		$related_groups_import_result = $this->group_porter->import_related_group_files( $field_values );

		$import_result = new Import_Result();
		$import_result->add_unique_id( $unique_id );
		$import_result->merge_related_groups_import_result( $related_groups_import_result );

		return $import_result;
	}

	protected function log_skipped_import( string $message, string $unique_id ): void {
		$this->logger->warning(
			$message,
			array( 'unique_id' => $unique_id )
		);
	}

	/**
	 * @param array<string,string> $field_values
	 *
	 * @return string[]|null null when the data.json is missing or invalid
	 */
	protected static function decode_data_json( array $field_values ): ?array {
		$data_json_string = $field_values[ Fs_Fields::DATA_JSON ] ?? '';
		/**
		 * @var string[]|null $data_json
		 */
		$data_json = json_decode( $data_json_string, true );

		$is_valid = is_array( $data_json ) &&
			count( $data_json ) > 0;

		return $is_valid ?
			$data_json :
			null;
	}

	protected function get_logger(): Logger {
		return $this->logger;
	}

	protected function maybe_show_import_result_message(): void {
		$post_type    = Query_Arguments::get_string_for_non_action( 'post_type' );
		$result_items = Query_Arguments::get_string_for_non_action( static::KEY_RESULT_ITEMS );

		$cpt_name       = $this->get_cpt_name();
		$is_result_page = $cpt_name === $post_type &&
			strlen( $result_items ) > 0;

		if ( $is_result_page ) {
			$this->show_import_result_message( $result_items );
		}
	}

	protected function show_import_result_message( string $result_items ): void {
		$import_result = self::parse_import_result( $result_items );
		$notice        = $this->compose_import_notice( $import_result );

		$this->html_renderer->print_html( $notice );
	}

	protected function compose_import_notice( Import_Result $import_result ): Html_Tag {
		$success_label = __( 'Success!', 'acf-views' );
		$success       = tag( 'p' )
			->content(
				$success_label
			);

		$item_paragraphs  = $this->compose_item_paragraphs( $import_result );
		$group_paragraphs = $this->compose_group_paragraphs( $import_result );
		$paragraphs       = array_merge(
			array( $success ),
			$item_paragraphs,
			$group_paragraphs
		);

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-success' ) )
			->content( ...$paragraphs );
	}

	/**
	 * @return Html_Tag[]
	 */
	protected function compose_item_paragraphs( Import_Result $import_result ): array {
		$link_lists = $this->get_item_link_lists( $import_result );
		$paragraphs = array();

		foreach ( $link_lists as $links ) {
			$links_count = count( $links );

			if ( $links_count > 0 ) {
				$paragraphs[] = self::imported_items_paragraph( $links_count );
				$paragraphs[] = self::links_paragraph( $links );
			}
		}

		return $paragraphs;
	}

	/**
	 * @return array<array<array{url:string,title:string}>> the layout links, then the selection links
	 */
	protected function get_item_link_lists( Import_Result $import_result ): array {
		$layout_links = array();
		$card_links   = array();
		$unique_ids   = $import_result->get_unique_ids();

		foreach ( $unique_ids as $unique_id ) {
			// views and cards have different storages,
			// while in this class we have only the single one.
			$cpt_data = $this->get_cpt_data( $unique_id );
			$link     = array(
				'url'   => $cpt_data->get_edit_post_link(),
				'title' => $cpt_data->title,
			);

			if ( $this->is_layout_item( $cpt_data ) ) {
				$layout_links[] = $link;
			} else {
				$card_links[] = $link;
			}
		}

		return array(
			$layout_links,
			$card_links,
		);
	}

	/**
	 * @return Html_Tag[]
	 */
	protected function compose_group_paragraphs( Import_Result $import_result ): array {
		$group_ids_by_vendor = $import_result->get_related_groups_import_result()
			->get_group_ids();
		$paragraphs          = array();

		foreach ( $group_ids_by_vendor as $vendor_name => $group_ids ) {
			$group_links = $this->get_group_links( $group_ids, $vendor_name );
			$summary     = self::compose_groups_summary( $vendor_name, $group_links );

			$paragraphs[] = $summary;
			$paragraphs[] = self::links_paragraph( $group_links );
		}

		return $paragraphs;
	}

	/**
	 * @param string[] $group_ids
	 *
	 * @return array<array{url:string,title:string}>
	 */
	protected function get_group_links( array $group_ids, string $vendor_name ): array {
		$group_links = array();

		foreach ( $group_ids as $group_id ) {
			$group_link_data = $this->provider_cluster->get_group_link_by_group_id( $group_id, $vendor_name );

			if ( is_array( $group_link_data ) ) {
				$group_links[] = array(
					'url'   => $group_link_data['url'],
					'title' => $group_link_data['title'],
				);
			}
		}

		return $group_links;
	}

	protected static function parse_import_result( string $result_items ): Import_Result {
		// result groups argument is optional, as can be no related items.
		$result_groups = Query_Arguments::get_string_for_non_action( static::KEY_RESULT_GROUPS );

		$import_result = new Import_Result();
		$import_result->from_query_string( $result_items, $result_groups );

		return $import_result;
	}

	/**
	 * @param array<array{url:string,title:string}> $group_links
	 */
	protected static function compose_groups_summary( string $vendor_name, array $group_links ): Html_Tag {
		$group_links_count = count( $group_links );

		$vendor_label = ucfirst( $vendor_name );
		$groups_label = _n(
			'group',
			'groups',
			$group_links_count,
			'acf-views'
		);
		// translators: x items successfully imported.
		$imported_label = __( 'successfully imported:', 'acf-views' );
		$groups_text    = sprintf(
			'%s %s %s %s',
			$group_links_count,
			$vendor_label,
			$groups_label,
			$imported_label
		);

		return tag( 'p' )
			->content(
				$groups_text
			);
	}

	protected function get_cpt_data_storage(): Cpt_Settings_Storage {
		return $this->cpt_settings_storage;
	}

	protected function get_provider_cluster(): Field_Provider_Cluster {
		return $this->provider_cluster;
	}

	protected static function imported_items_paragraph( int $items_count ): Html_Tag {
		$items_label = _n(
			'Item',
			'Items',
			$items_count,
			'acf-views'
		);
		// translators: x items successfully imported.
		$imported_label = __( 'successfully imported:', 'acf-views' );
		$items_text     = sprintf(
			'%s %s %s',
			$items_count,
			$items_label,
			$imported_label
		);

		return tag( 'p' )
			->content(
				$items_text
			);
	}

	/**
	 * @param array<array{url:string,title:string}> $links
	 */
	protected static function links_paragraph( array $links ): Html_Tag {
		$members = array();

		foreach ( $links as $link ) {
			// the 'br' goes between the links.
			$has_members = count( $members ) > 0;

			if ( $has_members ) {
				$members[] = tag( 'br' );
			}

			$link_tag = tag( 'a' )
				->attributes(
					array(
						'href'   => $link['url'],
						'target' => '_blank',
					)
				)
				->content(
					$link['title']
				);

			$members[] = $link_tag;
		}

		return tag( 'p' )
			->content( ...$members );
	}
}
