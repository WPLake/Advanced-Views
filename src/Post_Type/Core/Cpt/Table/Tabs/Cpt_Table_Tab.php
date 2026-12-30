<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
abstract class Cpt_Table_Tab extends Actor_Base implements Actor {

	private Cpt_Table $cpt_table;
	protected Row_Title_Composer $row_title_composer;

	public function __construct( Cpt_Table $cpt_table, Row_Title_Composer $row_title_composer ) {
		$this->cpt_table         = $cpt_table;
		$this->row_title_composer = $row_title_composer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		$cpt_name     = $this->get_cpt_name();
		$is_list_page = $route_detector->is_cpt_admin_route( $cpt_name, Route_Detector::CPT_LIST );

		if ( $is_list_page ) {
			$this->cpt_table->add_new_tab_callback( array( $this, 'add_tab' ) );

			self::add_action( 'admin_init', array( $this, 'maybe_perform_actions' ) );
			self::add_action( 'admin_notices', array( $this, 'maybe_show_action_result_message' ) );
		}
	}

	abstract protected function get_tab(): ?Tab_Data;

	abstract public function maybe_perform_actions(): void;

	abstract public function maybe_show_action_result_message(): void;

	/**
	 * @return Html_Node[]
	 */
	abstract public function row_title_nodes( Tab_Data $tab_data, Cpt_Settings $cpt_settings ): array;

	protected function get_cpt_name(): string {
		return $this->cpt_table->get_cpt_name();
	}

	protected function get_pagination_per_page(): int {
		return $this->cpt_table->get_pagination_per_page();
	}

	/**
	 * @return string[]
	 */
	protected function get_action_unique_ids( string $key_single_action, string $key_batch_action ): array {
		$is_batch_sync  = Query_Arguments::get_string_for_non_action( 'action2' ) === $key_batch_action;
		$is_single_sync = '' !== Query_Arguments::get_string_for_non_action( $key_single_action );

		if ( ( false === $is_batch_sync && false === $is_single_sync ) ||
			! Avf_User::can_manage() ) {
			return array();
		}

		return $is_batch_sync ?
			Query_Arguments::get_string_array_for_admin_action( 'post', 'bulk-posts' ) :
			array( Query_Arguments::get_string_for_admin_action( $key_single_action, 'bulk-posts' ) );
	}

	protected function get_cpt_table(): Cpt_Table {
		return $this->cpt_table;
	}

	public function add_tab(): void {
		$tab_data = $this->get_tab();

		// tab is optional (e.g. FS only).
		if ( null === $tab_data ) {
			return;
		}

		$tab_data->set_pagination_per_page( $this->get_pagination_per_page() );
		$this->cpt_table->add_tab( $tab_data );
	}
}
