<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use WP_Post;
use WP_REST_Request;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class State_Route_Provider extends Actor_Base implements Actor {
	protected Public_Cpt $public_cpt;
	protected string $route;
	/**
	 * @var State_Context_Provider[]
	 */
	protected array $context_providers;

	/**
	 * @param State_Context_Provider[] $context_providers
	 */
	public function __construct( Public_Cpt $public_cpt, string $route, array $context_providers ) {
		$this->public_cpt     = $public_cpt;
		$this->route          = $route;
		$this->context_providers = $context_providers;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	// by tests, json in post_meta in 13 times quicker than ordinary postMeta way (30ms per 10 objects vs 400ms).
	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	public function register_rest_routes(): void {
		$process_request = function ( WP_REST_Request $request ): array {
			$params = $request->get_json_params();

			return $this->process_state_request( $params );
		};
		$route_args      = array(
			'methods'             => 'POST',
			'callback'            => $process_request,
			'permission_callback' => fn(): bool => Avf_User::can_manage(),
		);

		register_rest_route(
			Plugin::REST_NAMESPACE,
			$this->route,
			$route_args
		);
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return array<string,mixed>
	 */
	protected function process_state_request( array $args ): array {
		$post = $this->get_requested_post( $args );

		if ( $post instanceof WP_Post ) {
			return $this->get_state_response( $post );
		}

		return array( 'error' => 'Post id is wrong' );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function get_requested_post( array $args ): ?WP_Post {
		$post_id = int( $args, '_postId' );
		$post    = get_post( $post_id );

		$cpt_name    = $this->public_cpt->cpt_name();
		$is_cpt_post = $post instanceof WP_Post &&
						$cpt_name === $post->post_type;

		return $is_cpt_post ?
			$post :
			null;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_state_response( WP_Post $post ): array {
		$response = array(
			'contexts' => array(),
		);

		foreach ( $this->context_providers as $context_provider ) {
			$provider_context = $context_provider->get_state_context( $post );
			$response      = array_replace_recursive( $response, $provider_context );
		}

		return $response;
	}
}
