<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * Composes the table of the custom (tab) rows, which replaces the native one.
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Custom_Table_Composer {
	/**
	 * @var callable(string, Cpt_Settings): Html_Node[]
	 */
	private $compose_column_nodes;

	/**
	 * @param callable(string, Cpt_Settings): Html_Node[] $compose_column_nodes
	 */
	public function __construct( callable $compose_column_nodes ) {
		$this->compose_column_nodes = $compose_column_nodes;
	}

	/**
	 * @return Html_Node[]
	 */
	public function compose_table( Tab_Data $tab_data ): array {
		$rows = $this->create_table_rows( $tab_data );

		return self::compose_custom_table( $rows );
	}

	/**
	 * @return Html_Tag[]
	 */
	protected function create_table_rows( Tab_Data $tab_data ): array {
		global $wp_list_table;

		$custom_table_items = $tab_data->get_items();

		// Get table columns.
		$columns = $wp_list_table->get_columns();
		$hidden  = get_hidden_columns( $wp_list_table->screen );

		$rows = array();

		foreach ( $custom_table_items as $cpt_data ) {
			$rows[] = $this->create_table_row(
				$tab_data,
				$cpt_data,
				$columns,
				$hidden
			);
		}

		return $rows;
	}

	/**
	 * @param array<string,string> $columns
	 * @param string[] $hidden_columns
	 */
	protected function create_table_row(
		Tab_Data $tab_data,
		Cpt_Settings $cpt_settings,
		array $columns,
		array $hidden_columns
	): Html_Tag {
		$cells = array();

		foreach ( $columns as $column_name => $column_label ) {
			$cells[] = $this->table_cell(
				$tab_data,
				$cpt_settings,
				$column_name,
				$column_label,
				$hidden_columns
			);
		}

		return tag( 'tr' )
			->content( ...$cells );
	}

	/**
	 * @param string[] $hidden_columns
	 */
	protected function table_cell(
		Tab_Data $tab_data,
		Cpt_Settings $cpt_settings,
		string $column_name,
		string $column_label,
		array $hidden_columns
	): Html_Tag {
		$classes = self::get_cell_classes(
			$column_name,
			$column_label,
			$hidden_columns
		);
		$content = $this->get_cell_content(
			$tab_data,
			$cpt_settings,
			$column_name
		);

		$is_checkbox = 'cb' === $column_name;
		$tag_name    = $is_checkbox ?
			'th' :
			'td';
		$colname     = $is_checkbox ?
			'' :
			$column_label;

		$attributes = array(
			'class'        => $classes,
			'data-colname' => $colname,
		);

		return tag( $tag_name )
			->attributes( $attributes )
			->content( ...$content );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function get_cell_content( Tab_Data $tab_data, Cpt_Settings $cpt_settings, string $column_name ): array {
		$content_resolvers = array(
			'cb'    => fn() => self::checkbox_cell_content( $cpt_settings ),
			'title' => fn() => $tab_data->row_title_nodes( $cpt_settings ),
		);
		$resolve_content   = $content_resolvers[ $column_name ] ?? fn() => ( $this->compose_column_nodes )( $column_name, $cpt_settings );

		return $resolve_content();
	}

	/**
	 * @param string[] $hidden_columns
	 *
	 * @return string[]
	 */
	protected static function get_cell_classes( string $column_name, string $column_label, array $hidden_columns ): array {
		$known_classes = array(
			'cb'    => 'check-column',
			'title' => sprintf( '%s column-%1$s column-primary', $column_name ),
		);
		$classes       = array( $known_classes[ $column_name ] ?? sprintf( '%s column-%1$s', $column_label ) );

		if ( in_array( $column_name, $hidden_columns, true ) ) {
			$classes[] = 'hidden';
		}

		return $classes;
	}

	/**
	 * @param Html_Tag[] $rows
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_custom_table( array $rows ): array {
		// hide the origin items until the custom items are pasted via JS.
		$hide_css = raw_html( '#the-list{opacity: 0; transition: opacity ease .1s;}' );
		$paste_js = raw_html( 'jQuery(document).ready(function(){jQuery("#the-list").html(jQuery("#acf-views-the-list").children()).css("opacity","1");});' );

		$hide_style   = tag( 'style' )
			->content( $hide_css );
		$table_body   = tag( 'tbody' )
			->attributes( array( 'id' => 'acf-views-the-list' ) )
			->content( ...$rows );
		$table        = tag( 'table' )
			->content( $table_body );
		$rows_table   = tag( 'div' )
			->attributes( array( 'style' => array( 'display' => 'none' ) ) )
			->content( $table );
		$paste_script = tag( 'script' )
			->attributes( array( 'type' => 'text/javascript' ) )
			->content( $paste_js );

		return array(
			$hide_style,
			$rows_table,
			$paste_script,
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function checkbox_cell_content( Cpt_Settings $cpt_settings ): array {
		$unique_id   = $cpt_settings->get_unique_id();
		$checkbox_id = sprintf( 'cb-select-%s', $unique_id );
		// translators: %s: item title.
		$select_label = __( 'Select %s', 'acf-views' );
		$select_text  = sprintf( $select_label, $cpt_settings->title );

		$label_attributes = array(
			'for'   => $checkbox_id,
			'class' => 'screen-reader-text',
		);
		$label            = tag( 'label' )
			->attributes( $label_attributes )
			->content( $select_text );

		$checkbox_attributes = array(
			'id'    => $checkbox_id,
			'type'  => 'checkbox',
			'value' => $unique_id,
			'name'  => 'post[]',
		);
		$checkbox            = tag( 'input' )
			->attributes( $checkbox_attributes );

		return array(
			$label,
			$checkbox,
		);
	}
}
