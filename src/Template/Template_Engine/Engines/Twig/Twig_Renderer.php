<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\Twig;

use Closure;
use Exception;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\File_Template_Renderer_Base;
use Org\Wplake\Advanced_Views\Vendors\Twig\Environment;
use Org\Wplake\Advanced_Views\Vendors\Twig\Loader\FilesystemLoader;
use Org\Wplake\Advanced_Views\Vendors\Twig\TwigFilter;
use Org\Wplake\Advanced_Views\Vendors\Twig\TwigFunction;
use WP_Filesystem_Base;
use WP_User;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

class Twig_Renderer extends File_Template_Renderer_Base {
	const ENVIRONMENT_ARGS = array(
		// will generate exception if a var doesn't exist instead of replace to NULL.
		'strict_variables' => true,
		// 'html' by default, just highlight that it's secure to not escape TWIG variable values in PHP
		'autoescape'       => 'html',
	);

	private ?FilesystemLoader $filesystem_loader;
	private ?Environment $environment;

	public function __construct( string $templates_folder, Logger $logger, Settings_Storage $settings, WP_Filesystem_Base $wp_filesystem_base, Html_Renderer $html_renderer ) {
		parent::__construct( $templates_folder, $logger, $settings, $wp_filesystem_base, $html_renderer );

		$this->filesystem_loader = null;
		$this->environment       = null;
	}

	public function is_available(): bool {
		// always available.
		return true;
	}

	/**
	 * @param array<string,mixed> $args
	 * @throws Exception
	 */
	protected function render( string $template_name, array $args ): string {
		$extension = $this->get_extension();
		$twig      = $this->get_twig();

		$file_parts = array(
			$template_name,
			$extension,
		);
		$file_name  = join( '.', $file_parts );

		return $twig->render( $file_name, $args );
	}

	protected function get_extension(): string {
		return 'twig';
	}

	protected function get_cache_file( string $unique_id ): string {
		// no caching enabled.
		return '';
	}

	/**
	 * @return mixed[]
	 */
	protected function get_custom_functions(): array {
		$interactivity_state = function ( string $store_namespace, array $state = array() ): void {
			if ( function_exists( 'wp_interactivity_state' ) ) {
				wp_interactivity_state( $store_namespace, $state );
			}
		};

		$interactivity_context = function ( array $context ): void {
			if ( function_exists( 'wp_interactivity_data_wp_context' ) ) {
				// @phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo wp_interactivity_data_wp_context( $context );
			}
		};

		$pagination_links = function ( array $args ): void {
			$paginate_links = paginate_links( $args );

			// null if less than 2 pages.
			if ( is_string( $paginate_links ) ) {
				// @phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $paginate_links;
			}
		};

		$data_printer = function ( $data ): void {
			// @phpcs:ignore 
			print_r( $data );
		};

		$query_argument = function ( string $arg_name = '' ) {
			$arg_value = Query_Arguments::get_string_for_non_action( $arg_name );

			return sanitize_text_field( $arg_value );
		};

		$user_role_checker = function ( string $role, string $user_id = '' ) {
			$is_user_given = strlen( $user_id ) > 0;
			$user          = $is_user_given ?
				get_user_by( 'id', $user_id ) :
				wp_get_current_user();

			return $user instanceof WP_User && in_array( $role, $user->roles, true );
		};

		return array(
			array(
				'wp_interactivity_state',
				$interactivity_state,
			),
			array(
				'wp_interactivity_data_wp_context',
				$interactivity_context,
			),
			array(
				'paginate_links',
				$pagination_links,
			),
			array(
				'print_r',
				$data_printer,
			),
			array(
				'_query_argument',
				$query_argument,
			),
			array(
				'_site_url',
				fn( string $path = '', $scheme = null ) => site_url( $path, $scheme ),
			),
			array(
				'_home_url',
				fn( string $path = '', $scheme = null ) => home_url( $path, $scheme ),
			),
			array(
				'_is_user_logged_in',
				fn() => is_user_logged_in(),
			),
			array(
				'_is_user_with_role',
				$user_role_checker,
			),
			array(
				'__',
				fn( string $label, string $text_domain = '' ) => Plugin::get_label_translation( $label, $text_domain ),
			),
		);
	}

	/**
	 * @return mixed[]
	 */
	protected function get_custom_filters(): array {
		return array(
			array(
				'translate',
				fn( string $label, string $text_domain = '' ) => Plugin::get_label_translation( $label, $text_domain ),
			),
		);
	}

	protected function init_twig(): Environment {
		$templates_folder        = $this->get_templates_folder();
		$this->filesystem_loader = new FilesystemLoader( $templates_folder );
		$environment             = new Environment(
			$this->filesystem_loader,
			self::ENVIRONMENT_ARGS
		);
		$this->environment       = $environment;

		self::add_invoke_filter( $environment );

		// reminder: TwigFunctions automatically escape the output
		// (as long you not pass ['is_safe' => ['html']] to the constructor).

		$this->add_custom_functions( $environment );
		$this->add_custom_filters( $environment );

		return $environment;
	}

	protected function add_custom_functions( Environment $environment ): void {
		$default_functions = $this->get_custom_functions();
		$custom_functions  = Plugin::apply_filters(
			array(
				'advanced_views/twig/custom_functions',
				'acf_views/twig/custom_functions',
			),
			$default_functions
		);
		$custom_functions  = arr( $custom_functions );

		foreach ( $custom_functions as $custom_function ) {
			$definition = self::parse_definition( $custom_function );

			if ( is_array( $definition ) ) {
				$twig_function = new TwigFunction( ...$definition );

				$environment->addFunction( $twig_function );
			}
		}
	}

	protected function add_custom_filters( Environment $environment ): void {
		$default_filters = $this->get_custom_filters();
		$custom_filters  = Plugin::apply_filters(
			array(
				'advanced_views/twig/custom_filters',
				'acf_views/twig/custom_filters',
			),
			$default_filters
		);
		$custom_filters  = arr( $custom_filters );

		foreach ( $custom_filters as $custom_filter ) {
			$definition = self::parse_definition( $custom_filter );

			if ( is_array( $definition ) ) {
				$twig_filter = new TwigFilter( ...$definition );

				$environment->addFilter( $twig_filter );
			}
		}
	}

	protected function get_twig(): Environment {
		if ( $this->environment instanceof Environment ) {
			return $this->environment;
		}

		return $this->init_twig();
	}

	/**
	 * @param mixed $definition [ name, callback, options ]
	 *
	 * @return array{0:string,1:callable,2:array<mixed>}|null
	 */
	protected static function parse_definition( $definition ): ?array {
		$definition = arr( $definition );
		$name       = string( $definition, 0 );
		$callback   = $definition[1] ?? null;
		$options    = arr( $definition, 2 );

		$is_valid = strlen( $name ) > 0 &&
					is_callable( $callback );

		return $is_valid ?
			array( $name, $callback, $options ) :
			null;
	}

	/**
	 * The 'invoke' filter is native since Twig 3.19 (we ship 3.7.1), so it's added here for the older versions.
	 * It must be added before the extensions are initialized (so no getFilter() check), and on 3.19+ it overrides the native one.
	 * todo remove it after the Twig upgrade to 3.19+.
	 */
	protected static function add_invoke_filter( Environment $environment ): void {
		$invoke_filter = new TwigFilter(
			'invoke',
			// Closure only: any callable would let a template run an arbitrary PHP function by its name.
			fn( Closure $callback, ...$arguments ) => $callback( ...$arguments )
		);

		$environment->addFilter( $invoke_filter );
	}
}
