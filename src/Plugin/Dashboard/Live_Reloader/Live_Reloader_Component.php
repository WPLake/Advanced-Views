<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard\Live_Reloader;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Template\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

class Live_Reloader_Component extends Actor_Base implements Actor {
	const QUERY_ARG = 'avf_live-reload';

	private bool $is_active;
	private bool $is_present;
	private string $parent_card_id;
	/**
	 * @var string[]
	 */
	private array $view_ids_inside_card;
	private int $cards_inner_counter;
	private Asset_Resolver $asset_resolver;
	private Settings_Storage $settings;
	protected Html_Renderer $html_renderer;

	public function __construct( Asset_Resolver $asset_resolver, Settings_Storage $settings, Html_Renderer $html_renderer ) {
		$this->asset_resolver       = $asset_resolver;
		$this->settings             = $settings;
		$this->is_active            = false;
		$this->is_present           = false;
		$this->parent_card_id       = '';
		$this->cards_inner_counter  = 0;
		$this->view_ids_inside_card = array();
		$this->html_renderer        = $html_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return ! $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'init', array( $this, 'set_is_active' ) );
		self::add_action( 'wp_footer', array( $this, 'maybe_enqueue_reloading_js' ) );
	}

	public function set_is_active(): void {
		$this->is_active = Avf_User::can_manage() &&
							'' !== Query_Arguments::get_string_for_non_action( self::QUERY_ARG );
	}

	public function set_parent_card_id( string $unique_id ): void {
		if ( '' !== $unique_id ) {
			// we store the top level card, as to update inner we still need to update the top level card.
			if ( 0 === $this->cards_inner_counter ) {
				$this->parent_card_id = $unique_id;
			}

			++$this->cards_inner_counter;
			return;
		}

		--$this->cards_inner_counter;

		if ( 0 !== $this->cards_inner_counter ) {
			return;
		}

		$this->parent_card_id       = '';
		$this->view_ids_inside_card = array();
	}

	/**
	 * @param array<string,mixed> $shortcode_arguments
	 */
	public function get_reloading_component( Cpt_Settings $cpt_settings, array $shortcode_arguments, bool $is_gutenberg_block ): string {
		if ( false === $this->is_active ) {
			return '';
		}

		$unique_id = $cpt_settings->get_unique_id();

		if ( '' !== $this->parent_card_id ) {
			// we need to keep View reloaders unique inside the Card (to avoid unnecessary duplications).
			if ( in_array( $unique_id, $this->view_ids_inside_card, true ) ) {
				return '';
			}

			$this->view_ids_inside_card[] = $unique_id;
		}

		$this->is_present = true;

		$element_data = array(
			'uniqueId'           => $unique_id,
			'codeHashes'         => $cpt_settings->get_code_hashes(),
			'parentCardId'       => $this->parent_card_id,
			'shortcodeArguments' => $shortcode_arguments,
			'isGutenbergBlock'   => $is_gutenberg_block,
		);

		$element_json = (string) wp_json_encode( $element_data );

		$tags = tag( 'avf-live-reloader' )
			->attributes(
				array(
					'hidden'       => true,
					'data-element' => $element_json,
				)
			);

		return $this->html_renderer->render_html( $tags );
	}

	public function maybe_enqueue_reloading_js(): void {
		if ( false === $this->is_present ) {
			return;
		}

		global $wp_query;

		// currently live reloading is available only for post/page/CPT requests.
		$is_post_related_request = $wp_query->queried_object instanceof WP_Post;

		$queried_object_id = $is_post_related_request ?
			get_queried_object_id() :
		0;
		$page_hash         = $is_post_related_request ?
			hash( 'md5', get_post( $queried_object_id )->post_modified ?? '' ) :
		'';

		wp_enqueue_script(
			'avf-live-reloading',
			$this->asset_resolver->get_asset_url( 'js/front/live-reloader.min.js' ),
			array(),
			$this->asset_resolver->get_version(),
			array(
				'in_footer' => true,
			)
		);

		wp_localize_script(
			'avf-live-reloading',
			'avfLiveReloading',
			array(
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				'postId'        => $queried_object_id,
				'postHash'      => $page_hash,
				'interval'      => $this->settings->get_live_reload_interval_seconds(),
				'inactiveDelay' => $this->settings->get_live_reload_inactive_delay_seconds(),
				// only when onPage dev mode is enabled, we don't need extensive console logging
				// if the common dev mode is enabled.
				'isDevMode'     => $this->settings->is_page_dev_mode(),
			)
		);
	}

	public function is_active(): bool {
		return $this->is_active;
	}

	public function get_manage_link( bool $is_activate ): string {
		if ( $is_activate ) {
			return add_query_arg(
				array(
					self::QUERY_ARG => '1',
				)
			);
		}

		return remove_query_arg( self::QUERY_ARG, );
	}
}
