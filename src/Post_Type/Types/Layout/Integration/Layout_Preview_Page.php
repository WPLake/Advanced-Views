<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration;

use Org\Wplake\Advanced_Views\Assets\Runtime\Preview\Preview_Page_Renderer;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * The virtual page '/_advanced_views_preview_/?_id=x&...' that prints the Layout preview document.
 * The query arguments are the shortcode ones, see Layout_Shortcode_Renderer::get_supported_args(), prefixed in the URL
 * to avoid clashes with the WordPress query vars (e.g. 'name' is a post slug there).
 */
final class Layout_Preview_Page extends Actor_Base implements Actor {
	const PAGE_SLUG       = '_advanced_views_preview_';
	const ARGUMENT_PREFIX = '_';

	private Layout_Shortcode_Renderer $shortcode_renderer;
	private Preview_Page_Renderer $page_renderer;

	public function __construct( Layout_Shortcode_Renderer $shortcode_renderer, Preview_Page_Renderer $page_renderer ) {
		$this->shortcode_renderer = $shortcode_renderer;
		$this->page_renderer      = $page_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$is_front_route = ! $route_detector->is_admin_route();
		$is_page_path   = self::is_page_path();

		return $is_front_route && $is_page_path;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// before the theme template is chosen, and before the page buffer of Front_Page_Buffer starts.
		self::add_action( 'template_redirect', array( $this, 'print_preview_page' ), 0 );
	}

	/**
	 * @param array<string,string> $args The shortcode arguments, including the 'id'.
	 */
	public static function build_preview_url( array $args ): string {
		$page_path = sprintf( '/%s', self::PAGE_SLUG );
		$page_url  = home_url( $page_path );

		$prefixed_args = array();

		foreach ( $args as $name => $value ) {
			$prefixed_args[ self::ARGUMENT_PREFIX . $name ] = $value;
		}

		return add_query_arg( $prefixed_args, $page_url );
	}

	public function print_preview_page(): void {
		if ( Avf_User::can_manage() ) {
			$this->print_preview_document();
		}

		$message  = esc_html__( 'Sorry, you are not allowed to preview this.', 'acf-views' );
		$die_args = array( 'response' => 403 );

		wp_die( $message, '', $die_args );
	}

	protected function print_preview_document(): void {
		$args     = self::read_arguments();
		$html     = $this->shortcode_renderer->render_shortcode( $args );
		$document = $this->page_renderer->render_page( $html );

		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		// @phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $document;

		exit;
	}

	/**
	 * @return array<string,string>
	 */
	protected static function read_arguments(): array {
		$names = Layout_Shortcode_Renderer::get_supported_args();
		$args  = array();

		foreach ( $names as $name ) {
			$value     = Query_Arguments::get_string_for_non_action( self::ARGUMENT_PREFIX . $name );
			$is_filled = strlen( $value ) > 0;

			if ( $is_filled ) {
				$args[ $name ] = $value;
			}
		}

		return $args;
	}

	protected static function is_page_path(): bool {
		$request_path = self::get_request_path();
		$page_path    = self::get_page_path();

		$request_path = untrailingslashit( $request_path );
		$page_path    = untrailingslashit( $page_path );

		return $page_path === $request_path;
	}

	protected static function get_request_path(): string {
		$request_uri = Query_Arguments::get_string_for_non_action( 'REQUEST_URI', Query_Arguments::SOURCE_SERVER );

		return (string) wp_parse_url( $request_uri, PHP_URL_PATH );
	}

	protected static function get_page_path(): string {
		$page_url = home_url( sprintf( '/%s', self::PAGE_SLUG ) );

		return (string) wp_parse_url( $page_url, PHP_URL_PATH );
	}
}
