<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Overview;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Item_Refresher;
use Closure;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Query;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\any;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Layout_Cpt_Table extends Cpt_Table {
	const COLUMN_TYPE          = self::COLUMN_PREFIX . 'type';
	const COLUMN_DESCRIPTION   = self::COLUMN_PREFIX . 'description';
	const COLUMN_SHORTCODE     = self::COLUMN_PREFIX . 'shortcode';
	const COLUMN_LAST_MODIFIED = self::COLUMN_PREFIX . 'lastModified';
	const COLUMN_RELATIONS     = self::COLUMN_PREFIX . 'relations';

	private Postbox_Printer $postbox;
	private Relation_Html_Printer $relation_printer;

	public function __construct(
		Layout_Settings_Storage $cpt_settings_storage,
		Layout_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Relation_Html_Printer $relation_printer,
		Html_Renderer $html_renderer,
		Asset_Resolver $asset_resolver,
		Item_Refresher $item_refresher
	) {
		parent::__construct(
			$cpt_settings_storage,
			$public_cpt,
			$html_renderer,
			$asset_resolver,
			$item_refresher
		);

		$this->postbox          = $postbox;
		$this->relation_printer = $relation_printer;
	}

	/**
	 * @param array<string, string> $columns
	 *
	 * @return array<string, string>
	 */
	public static function get_sortable_columns( array $columns ): array {
		$sortable_columns = array(
			self::COLUMN_LAST_MODIFIED => self::COLUMN_LAST_MODIFIED,
		);

		return array_merge( $columns, $sortable_columns );
	}

	public static function add_sortable_columns_to_request( WP_Query $wp_query ): void {
		if ( is_admin() ) {
			self::apply_order_by( $wp_query );
		}
	}

	/**
	 * @param array<string,string> $columns
	 *
	 * @return array<string,string>
	 */
	public function get_columns( array $columns ): array {
		unset( $columns['date'] );

		$own_columns = array(
			self::COLUMN_DESCRIPTION   => __( 'Admin Note', 'acf-views' ),
			self::COLUMN_RELATIONS     => __( 'Navigation', 'acf-views' ),
			self::COLUMN_SHORTCODE     => __( 'Embedding Shortcode', 'acf-views' ),
			self::COLUMN_LAST_MODIFIED => __( 'Modified', 'acf-views' ),
		);
		$type_column = array( self::COLUMN_TYPE => __( 'Type', 'acf-views' ) );

		$typed_columns = self::insert_after_title( $columns, $type_column );

		return array_merge( $typed_columns, $own_columns );
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		parent::set_route_hooks( $route_detector );

		self::add_action( 'pre_get_posts', array( $this, 'add_sortable_columns_to_request' ) );

		$cpt_name    = $this->get_cpt_name();
		$filter_name = sprintf( 'manage_edit-%s_sortable_columns', $cpt_name );

		self::add_filter( $filter_name, array( $this, 'get_sortable_columns' ) );
	}

	public function get_copyable_columns(): array {
		return array( self::COLUMN_SHORTCODE );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function column_nodes( string $short_column_name, Cpt_Settings $cpt_settings ): array {
		if ( $cpt_settings instanceof Layout_Settings ) {
			return $this->layout_column_nodes( $short_column_name, $cpt_settings );
		}

		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	protected function layout_column_nodes( string $short_column_name, Layout_Settings $layout_settings ): array {
		$column_resolvers = $this->get_column_resolvers( $layout_settings );
		$column_resolver  = any( $column_resolvers, $short_column_name );

		if ( is_callable( $column_resolver ) ) {
			return $column_resolver();
		}

		return array();
	}

	/**
	 * @return array<string, Closure(): Html_Node[]>
	 */
	protected function get_column_resolvers( Layout_Settings $layout_settings ): array {
		return array(
			self::COLUMN_TYPE          => fn() => array( $layout_settings->get_type_label() ),
			self::COLUMN_DESCRIPTION   => fn() => array( $layout_settings->description ),
			self::COLUMN_SHORTCODE     => fn() => $this->shortcode_nodes( $layout_settings ),
			self::COLUMN_RELATIONS     => fn() => $this->relation_nodes( $layout_settings ),
			self::COLUMN_LAST_MODIFIED => fn() => self::get_date_column( $layout_settings, 'modified' ),
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected function shortcode_nodes( Layout_Settings $layout_settings ): array {
		$unique_id        = $layout_settings->get_unique_id( true );
		$is_internal_only = $layout_settings->is_for_internal_usage_only();

		return $this->postbox->postbox_shortcode_nodes(
			$unique_id,
			true,
			$this->public_plugin_cpt,
			$layout_settings->title,
			false,
			$is_internal_only
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected function relation_nodes( Layout_Settings $layout_settings ): array {
		return $this->relation_printer->compose_relations_column( $layout_settings );
	}

	protected function get_unique_id_prefix(): string {
		return Layout_Settings::UNIQUE_ID_PREFIX;
	}

	protected static function apply_order_by( WP_Query $wp_query ): void {
		$order_by = $wp_query->get( 'orderby' );

		switch ( $order_by ) {
			case self::COLUMN_LAST_MODIFIED:
				$wp_query->set( 'orderby', 'post_modified' );
				break;
		}
	}

	/**
	 * @param array<string,string> $columns
	 * @param array<string,string> $inserted_columns
	 *
	 * @return array<string,string>
	 */
	protected static function insert_after_title( array $columns, array $inserted_columns ): array {
		$title_end_position = self::get_title_end_position( $columns );
		$before_columns     = array_slice(
			$columns,
			0,
			$title_end_position,
			true
		);
		$after_columns      = array_slice(
			$columns,
			$title_end_position,
			null,
			true
		);

		return array_merge(
			$before_columns,
			$inserted_columns,
			$after_columns
		);
	}

	/**
	 * @param array<string,string> $columns
	 */
	protected static function get_title_end_position( array $columns ): int {
		$column_names   = array_keys( $columns );
		$title_position = array_search( 'title', $column_names, true );

		return is_int( $title_position ) ?
			$title_position + 1 :
			count( $columns );
	}
}
