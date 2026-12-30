<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Template\Assets\Admin_Assets;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use WP_Screen;

final class Page_Context_Localizer extends Actor_Base implements Actor {
	protected Public_Cpt $public_cpt;
	protected string $state_route;
	/**
	 * @var Page_Context_Provider[]
	 */
	protected array $context_providers;

	/**
	 * @param Page_Context_Provider[] $context_providers
	 */
	public function __construct( Public_Cpt $public_cpt, string $state_route, array $context_providers ) {
		$this->public_cpt     = $public_cpt;
		$this->state_route  = $state_route;
		$this->context_providers = $context_providers;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// after Admin_Assets has enqueued the script.
		self::add_action( 'admin_enqueue_scripts', array( $this, 'localize_page_context' ), 20 );
	}

	public function localize_page_context(): void {
		if ( $this->is_our_screen() ) {
			$this->localize_script();
		}
	}

	protected function localize_script(): void {
		$handle    = Admin_Assets::resolve_item_script_handle();
		$page_context = $this->compose_page_context();

		wp_localize_script( $handle, 'acf_views', $page_context );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function compose_page_context(): array {
		global $post;

		$page_context = $this->get_default_page_context();

		foreach ( $this->context_providers as $context_provider ) {
			$provider_context = $context_provider->get_page_js_context( $post );
			$page_context     = array_merge( $page_context, $provider_context );
		}

		return $page_context;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_default_page_context(): array {
		$is_post_box_request_required = $this->is_post_box_request_required();

		return array(
			'refreshRoute'             => $this->state_route,
			'ajaxUrl'                  => admin_url( 'admin-ajax.php' ),
			'refreshNonce'             => wp_create_nonce( 'wp_rest' ),
			'isWordpressComHosting'    => Plugin::is_wordpress_com_hosting(),
			'isPostboxRequestRequired' => $is_post_box_request_required,
			// defaults, as not every CPT has a provider for them.
			'lazyFields'               => array(),
			'fieldHints'               => array(),
			'contexts'                 => array(),
		);
	}

	protected function is_post_box_request_required(): bool {
		// if permalink structure isn't set (?id=x), then the first postbox request is required
		// (otherwise the post status will left 'auto-draft').
		$permalink_structure = get_option( 'permalink_structure' );

		$is_add_screen = $this->is_our_add_screen();
		$is_required   = '' === $permalink_structure &&
						$is_add_screen;

		return $is_required;
	}

	protected function is_our_screen(): bool {
		$screen   = get_current_screen();
		$cpt_name = $this->public_cpt->cpt_name();

		$is_our_screen = $screen instanceof WP_Screen &&
						'post' === $screen->base &&
						$cpt_name === $screen->post_type;

		return $is_our_screen;
	}

	protected function is_our_add_screen(): bool {
		$is_our_screen = $this->is_our_screen();
		$screen        = get_current_screen();

		$is_add_screen = $is_our_screen &&
						$screen instanceof WP_Screen &&
						'add' === $screen->action;

		return $is_add_screen;
	}
}
