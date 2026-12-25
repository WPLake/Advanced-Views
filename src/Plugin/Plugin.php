<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Environment\External_Links;
use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

class Plugin extends Actor_Base implements Actor {
	const TOOLS_PAGE_SLUG = 'avf-tools';
	// single product slug. Do not override in Pro, as it's used as a prefix for Gutenberg blocks and more.
	const PRODUCT_SLUG   = 'acf-views';
	const REST_NAMESPACE = 'advanced_views/v1';

	protected bool $is_pro_edition = false;
	private bool $is_switching_versions;

	private Options_Storage $options;
	protected Html_Renderer $html_renderer;

	public function __construct( Options_Storage $options, Html_Renderer $html_renderer ) {
		$this->options               = $options;
		$this->is_switching_versions = false;
		$this->html_renderer         = $html_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public static function get_theme_text_domain(): string {
		$theme_text_domain = wp_get_theme()->get( 'TextDomain' );

		return string( $theme_text_domain );
	}

	public static function get_label_translation( string $label, string $text_domain = '' ): string {
		$text_domain = '' !== $text_domain ?
			$text_domain :
			self::get_theme_text_domain();

		// escape quotes to keep compatibility with the generated translation file
		// (quotes there escaped to prevent breaking the PHP string).
		$label = str_replace( "'", '&#039;', $label );
		$label = str_replace( '"', '&quot;', $label );

		// this call is used only for translating within user (Twig) templates.
		$translation = call_user_func_array( '__', array( $label, $text_domain ) );

		$translation = str_replace( '&#039;', "'", $translation );
		$translation = str_replace( '&quot;', '"', $translation );

		return $translation;
	}

	/**
	 * @param string|string[] $hook_names
	 * @param mixed $value
	 * @param mixed[] $args
	 *
	 * @return mixed
	 */
	public static function apply_filters( $hook_names, $value, ...$args ) {
		$hook_names = is_array( $hook_names ) ?
			$hook_names :
			array( $hook_names );

		foreach ( $hook_names as $hook_name ) {
			// @phpstan-ignore-next-line
			$value = apply_filters( $hook_name, $value, ...$args );
		}

		return $value;
	}

	/**
	 * @param callable(): void $callback
	 */
	public static function on_translations_ready( callable $callback ): void {
		add_action( 'init', $callback );
	}

	public static function get_current_admin_url(): string {
		$uri = Query_Arguments::get_string_for_non_action( 'REQUEST_URI', 'server' );
		$uri = preg_replace( '|^.*/wp-admin/|i', '', $uri );

		if ( null === $uri ) {
			return '';
		}

		return remove_query_arg(
			array( '_wpnonce' ),
			admin_url( $uri )
		);
	}

	public static function get_pro_only_label(): string {
		return __( '[Pro-only]', 'acf-views' );
	}

	public static function get_name(): string {
		return __( 'Advanced Views', 'acf-views' );
	}

	public static function uploads_folder(): string {
		$uploads = wp_upload_dir();

		return sprintf( '%s/acf-views', $uploads['basedir'] );
	}

	/**
	 * @param string[] $target_base
	 */
	public static function is_cpt_screen( string $scpt_name, array $target_base = array( 'post', 'add' ) ): bool {
		$current_screen = get_current_screen();

		if ( null === $current_screen ) {
			return false;
		}

		$is_target_post = in_array( $current_screen->id, array( $scpt_name ), true ) ||
							in_array( $current_screen->post_type, array( $scpt_name ), true );

		// base = edit (list management), post (editing), add (adding).
		return $is_target_post &&
				in_array( $current_screen->base, $target_base, true );
	}

	public static function get_admin_url(
		string $page = '',
		?string $cpt_name = null,
		string $base = 'edit.php'
	): string {
		$cpt_name = is_null( $cpt_name ) ?
			Hard_Layout_Cpt::cpt_name() :
			$cpt_name;

		$page_arg = '' !== $page ?
			'&page=' . $page :
			'';

		// don't use just '/wp-admin/x' as some websites can have custom admin url, like 'wp.org/wordpress/wp-admin'.
		$page_url = get_admin_url( null, $base . '?post_type=' );

		return $page_url . $cpt_name . $page_arg;
	}

	// for some reason, ACF ajax form validation doesn't work on the wordpress.com hosting. So need to use a special approach.
	public static function is_wordpress_com_hosting(): bool {
		return defined( 'WPCOMSH_VERSION' ) ||
				defined( 'WPCOM_CORE_ATOMIC_PLUGINS' );
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// not only the admin routes, as the other edition can be activated by WP-CLI too.
		self::add_action( 'activated_plugin', array( $this, 'deactivate_other_instances' ) );

		if ( $route_detector->is_admin_route() ) {
			self::add_action( 'admin_notices', array( $this, 'maybe_show_compatibility_warnings' ) );
			self::add_action( 'pre_current_active_plugins', array( $this, 'show_plugin_deactivated_notice' ) );
		}
	}

	public function is_activated_pro(): bool {
		return false;
	}

	public function get_pro_field_label( string $label ): string {
		if ( ! $this->is_activated_pro() ) {
			$parts = array(
				$label,
				self::get_pro_only_label(),
			);

			return join( ' ', $parts );
		}

		return $label;
	}

	public function is_pro_edition(): bool {
		return $this->is_pro_edition;
	}

	public function maybe_show_compatibility_warnings(): void {
		if ( function_exists( 'ini_get' ) &&
			'0' === ini_get( 'opcache.save_comments' ) ) {
			$this->print_opcache_compatibility_warning();
		}
	}

	public function deactivate_other_instances( string $activated_plugin ): void {
		if ( ! in_array(
			$activated_plugin,
			array( 'acf-views/acf-views.php', 'acf-views-pro/acf-views-pro.php' ),
			true
		) ) {
			return;
		}

		$plugin_to_deactivate  = 'acf-views/acf-views.php';
		$deactivated_notice_id = 1;

		// If we just activated the free version, deactivate the pro version.
		if ( $activated_plugin === $plugin_to_deactivate ) {
			$plugin_to_deactivate  = 'acf-views-pro/acf-views-pro.php';
			$deactivated_notice_id = 2;
		}

		if ( is_multisite() &&
			is_network_admin() ) {
			$active_plugins = (array) get_site_option( 'active_sitewide_plugins', array() );
			$active_plugins = array_keys( $active_plugins );
		} else {
			$active_plugins = (array) get_option( 'active_plugins', array() );
		}

		foreach ( $active_plugins as $plugin_basename ) {
			if ( $plugin_to_deactivate !== $plugin_basename ) {
				continue;
			}

			$this->options::set_transient(
				Options_Storage::TRANSIENT_DEACTIVATED_OTHER_INSTANCES,
				$deactivated_notice_id,
				1 * HOUR_IN_SECONDS
			);
			// flag that allows to detect this switching. E.g. Twig won't remove the templates dir.
			$this->is_switching_versions = true;

			deactivate_plugins( $plugin_basename );

			return;
		}
	}

	// notice when either Basic or Pro was automatically deactivated.
	public function show_plugin_deactivated_notice(): void {
		$deactivate_notice_id = $this->options::get_transient( Options_Storage::TRANSIENT_DEACTIVATED_OTHER_INSTANCES );
		$deactivate_notice_id = int( $deactivate_notice_id );

		// not set = false = 0.
		if ( ! in_array( $deactivate_notice_id, array( 1, 2 ), true ) ) {
			return;
		}

		$message = sprintf(
			'%s "%s".',
			__(
				"'Advanced Views Lite' and 'Advanced Views Pro' should not be active at the same time. We've automatically deactivated",
				'acf-views'
			),
			1 === $deactivate_notice_id ?
				__( 'Advanced Views Lite', 'acf-views' ) :
				__( 'Advanced Views Pro', 'acf-views' )
		);

		$this->options::delete_transient( Options_Storage::TRANSIENT_DEACTIVATED_OTHER_INSTANCES );

		$tags = tag( 'div' )
			->attributes( array( 'class' => 'notice notice-warning' ) )
			->content(
				tag( 'p' )
					->content(
						$message
					)
			);

		$this->html_renderer->print_html( $tags );
	}

	public function is_switching_versions(): bool {
		return $this->is_switching_versions;
	}

	protected function print_opcache_compatibility_warning(): void {
		$detected_message = __(
			'Compatibility issue detected! "Advanced Views" plugin requires "PHPDoc" comments in code.',
			'acf-views'
		);
		$action_message   = __(
			'Please change the "opcache.save_comments" option in your php.ini file to the default value of "1" on your hosting.',
			'acf-views'
		);
		$read_more_label  = __( 'Read more', 'acf-views' );

		$read_more_link = tag( 'a' )
			->attributes(
				array(
					'target' => '_blank',
					'href'   => External_Links::CONFLICTS_URL,
				)
			)
			->content(
				$read_more_label
			);

		$detected_text = sprintf( '%s ', $detected_message );
		$action_text   = sprintf( '%s ', $action_message );

		$tags = tag( 'div' )
			->attributes( array( 'class' => 'notice notice-error' ) )
			->content(
				tag( 'p' )
					->content(
						$detected_text,
						tag( 'br' ),
						$action_text,
						$read_more_link
					)
			);

		$this->html_renderer->print_html( $tags );
	}
}
