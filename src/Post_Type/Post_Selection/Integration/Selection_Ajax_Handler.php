<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Integration;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;

final class Selection_Ajax_Handler extends Actor_Base implements Actor {
	private Selection_Cpt $selection_cpt;
	private Selection_Settings_Storage $selections_settings_storage;
	private Selection_Factory $selection_factory;
	private Selection_Renderer $selection_renderer;

	public function __construct(
		Selection_Cpt $selection_cpt,
		Selection_Settings_Storage $selections_settings_storage,
		Selection_Factory $selection_factory,
		Selection_Renderer $selection_renderer
	) {
		$this->selection_cpt               = $selection_cpt;
		$this->selections_settings_storage = $selections_settings_storage;
		$this->selection_factory           = $selection_factory;
		$this->selection_renderer          = $selection_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return wp_doing_ajax();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'wp_ajax_nopriv_advanced_views', array( $this, 'get_ajax_response' ) );
		self::add_action( 'wp_ajax_advanced_views', array( $this, 'get_ajax_response' ) );

		$cpt_name    = $this->selection_cpt->cpt_name();
		$nopriv_hook = sprintf( 'wp_ajax_nopriv_%s', $cpt_name );
		$hook        = sprintf( 'wp_ajax_%s', $cpt_name );

		self::add_action( $nopriv_hook, array( $this, 'load_more_ajax' ) );
		self::add_action( $hook, array( $this, 'load_more_ajax' ) );
	}

	public function get_ajax_response(): void {
		$selection_id = Query_Arguments::get_string_for_non_action(
			array( '_cardId', '_post-selection-id' ),
			Query_Arguments::SOURCE_REQUEST
		);

		$is_selection_request = strlen( $selection_id ) > 0;

		// otherwise it may be a Layout request.
		if ( $is_selection_request ) {
			$this->send_selection_response( $selection_id );
		}
	}

	public function load_more_ajax(): void {
		$response = array(
			'error' => '',
			'html'  => '',
		);

		// string, as unique_id is expected (or int for back compatibility).
		$card_id     = Query_Arguments::get_string_for_non_action( '_acfCardId', 'post' );
		$page_number = Query_Arguments::get_int_for_non_action( '_pageNumber', 'post' );

		$is_request_wrong = '0' === $card_id ||
			0 === $page_number;

		if ( $is_request_wrong ) {
			$response['error'] .= __( 'Request is wrong, required fields are missing.', 'acf-views' );
			echo wp_json_encode( $response );

			exit;
		}

		// can be post id for back compatibility
		// type and post_status will be verified in this call.
		$cards_storage  = $this->selections_settings_storage;
		$cpt_name       = $this->selection_cpt->cpt_name();
		$card_unique_id = $cards_storage->get_unique_id_from_shortcode_id( $card_id, $cpt_name );

		if ( '' === $card_unique_id ) {
			$response['error'] .= __( 'Request is wrong, Selection is missing.', 'acf-views' );
			echo wp_json_encode( $response );

			exit;
		}

		$card_data = $cards_storage->get( $card_unique_id );

		if ( ! $card_data->is_with_pagination() ) {
			$response['error'] .= __( 'Request is wrong, Selection is unavailable.', 'acf-views' );
			echo wp_json_encode( $response );

			exit;
		}

		$query_context = Query_Context::new_instance()
			->set_page_number( $page_number );

		$response['html'] = $this->selection_renderer->render(
			$card_data,
			$query_context,
			true
		);

		echo wp_json_encode( $response );

		exit;
	}

	protected function send_selection_response( string $selection_id ): void {
		$response = $this->get_selection_response( $selection_id );
		$json     = wp_json_encode( $response );

		echo $json;
		exit;
	}

	/**
	 * @return array<int|string,mixed>
	 */
	protected function get_selection_response( string $selection_id ): array {
		$cpt_name  = $this->selection_cpt->cpt_name();
		$unique_id = $this->selections_settings_storage->get_unique_id_from_shortcode_id( $selection_id, $cpt_name );
		$is_found  = strlen( $unique_id ) > 0;

		if ( $is_found ) {
			return $this->selection_factory->get_ajax_response( $unique_id );
		}

		return array(
			'_error' => __( 'Post Selection ID is wrong', 'acf-views' ),
		);
	}
}
