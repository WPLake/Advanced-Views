<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Bridge\Controllers\Layout\Template_Controller;
use Org\Wplake\Advanced_Views\Bridge\Controllers\Request_Controller;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer_Storage;
use WP_REST_Request;
use function Org\Wplake\Advanced_Views\Utils\eval_snippet;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Post_Query;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Template\Selection_Markup;

class Selection_Instance extends Instance {
	private Post_Selection_Settings $settings;
	private Post_Query $post_query;
	private Selection_Markup $post_selection_markup;
	private Template_Renderer_Storage $template_renderer_storage;
	private int $pages_amount;
	/**
	 * @var int[]
	 */
	private array $post_ids;

	public function __construct(
		Template_Renderer_Storage $template_renderer_storage,
		Post_Selection_Settings $post_selection_settings,
		Post_Query $post_query,
		Selection_Markup $post_selection_markup,
		Html_Renderer $html_renderer,
		string $classes = ''
	) {
		parent::__construct( $post_selection_settings, $html_renderer, $classes );

		$this->settings                  = $post_selection_settings;
		$this->post_query                = $post_query;
		$this->post_selection_markup     = $post_selection_markup;
		$this->template_renderer_storage = $template_renderer_storage;
		$this->pages_amount              = 0;
		$this->post_ids                  = array();
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_ajax_response( string $php_code = '' ): array {
		return parent::get_ajax_response( $this->get_card_data()->extra_query_arguments );
	}

	public function get_rest_api_response( WP_REST_Request $wprest_request, string $php_code = '' ): array {
		return parent::get_rest_api_response( $wprest_request, $this->get_card_data()->extra_query_arguments );
	}

	/**
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	public function get_rest_api_response_args( WP_REST_Request $wprest_request, $controller ): array {
		if ( $controller instanceof Request_Controller ) {
			$controller->set_container( $this->get_container() );

			return $controller->get_rest_api_response( $wprest_request );
		}

		return array();
	}

	public function render(
		Query_Context $query_context,
		bool $is_load_more = false
	): string {
		$posts_data = $this->post_query->query_posts( $this->settings, $query_context );

		$this->pages_amount = int( $posts_data, 'pagesAmount' );

		$post_ids       = arr( $posts_data, 'postIds' );
		$this->post_ids = array_map(
			fn( $post_id ) => int( $post_id ),
			$post_ids
		);

		$template = $is_load_more ?
			$this->get_loop_template() :
			$this->get_template();

		$twig_variables = $this->get_template_variables( false, $query_context->get_custom_arguments() );

		ob_start();
		$this->render_template( $template, $twig_variables );

		return (string) ob_get_clean();
	}

	public function getCardData(): Post_Selection_Settings {
		return $this->settings;
	}

	protected function get_loop_template(): string {
		ob_start();
		$this->post_selection_markup->print_loop( $this->settings );

		return (string) ob_get_clean();
	}

	/**
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	protected function get_ajax_response_args( $controller ): array {
		if ( $controller instanceof Request_Controller ) {
			$controller->set_container( $this->get_container() );

			return $controller->get_ajax_response();
		}

		return array();
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected function get_template_variables( bool $is_for_validation = false, array $custom_arguments = array() ): array {
		return $is_for_validation ?
			$this->get_validation_variables() :
			$this->get_render_variables( $custom_arguments );
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected function get_render_variables( array $custom_arguments ): array {
		$card_data       = $this->get_card_data();
		$short_unique_id = $card_data->get_unique_id( true );
		$container       = $this->get_container();
		$twig_variables  = $this->get_system_variables();

		$custom_variables = static::get_custom_template_variables(
			$short_unique_id,
			$card_data->extra_query_arguments,
			$twig_variables,
			$custom_arguments,
			$container
		);

		return $this->merge_custom_variables( $twig_variables, $custom_variables );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_validation_variables(): array {
		$card_data       = $this->get_card_data();
		$short_unique_id = $card_data->get_unique_id( true );
		$container       = $this->get_container();
		$twig_variables  = $this->get_system_variables();

		$custom_variables = static::get_custom_validation_variables(
			$short_unique_id,
			$card_data->extra_query_arguments,
			$twig_variables,
			array(),
			$container
		);

		return $this->merge_custom_variables( $twig_variables, $custom_variables );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_system_variables(): array {
		$twig_variables = $this->get_default_template_variables();

		foreach ( self::get_system_variable_names() as $name ) {
			$system_vars = key_exists( $name, $twig_variables ) &&
							is_array( $twig_variables[ $name ] ) ?
				$twig_variables[ $name ] :
				array();

			$twig_variables[ $name ] = array_merge(
				$system_vars,
				array(
					'pagination_type' => $this->get_card_data()->pagination_type,
					'load_more_label' => $this->get_card_data()->get_load_more_button_label_translation(),
				)
			);
		}

		return $twig_variables;
	}

	/**
	 * @param array<string,mixed> $twig_variables
	 * @param array<string,mixed> $custom_variables
	 *
	 * @return array<string,mixed>
	 */
	protected function merge_custom_variables( array $twig_variables, array $custom_variables ): array {
		$short_unique_card_id = $this->get_card_data()->get_unique_id( true );

		$custom_variables = Plugin::apply_filters(
			array(
				'advanced_views/post_selection/custom_variables',
				'acf_views/card/custom_variables',
			),
			$custom_variables,
			$short_unique_card_id
		);
		$custom_variables = Plugin::apply_filters(
			array(
				sprintf( 'advanced_views/post_selection/custom_variables/selection_id=%s', $short_unique_card_id ),
				sprintf( 'acf_views/card/custom_variables/card_id=%s', $short_unique_card_id ),
			),
			$custom_variables,
			$short_unique_card_id
		);
		$custom_variables = arr( $custom_variables );

		foreach ( $custom_variables as $name => $value ) {
			$name = string( $name );
			$name = str_replace( '-', '_', $name );
			$name = str_replace( ' ', '_', $name );

			$twig_variables[ $name ] = $value;
		}

		return $twig_variables;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_default_template_variables(): array {
		$system_variables = array();

		$short_layout_id = str_replace(
			Layout_Settings::UNIQUE_ID_PREFIX,
			'',
			$this->settings->acf_view_id
		);

		foreach ( self::get_system_variable_names() as $name ) {
			$system_variables[ $name ] = array(
				'id'                     => $this->settings->get_markup_id(),
				// short unique id is expected in the shortcode arguments.
				'view_id'                => $short_layout_id, // for back compatibility.
				'layout_id'              => $short_layout_id,
				'no_posts_found_message' => $this->settings->get_no_posts_found_message_translation(),
				'post_ids'               => $this->post_ids,
				'classes'                => $this->get_classes(),
				'pages_amount'           => $this->get_pages_amount(),
			);
		}

		return $system_variables;
	}

	/**
	 * @param array<string,mixed> $variables
	 */
	protected function render_template(
		string $template,
		array $variables,
		bool $is_for_validation = false
	): bool {
		$template_engine = $this->template_renderer_storage
			->resolve_renderer( $this->settings->template_engine );

		ob_start();

		if ( null !== $template_engine ) {
			$template_engine->print(
				$this->settings->get_unique_id(),
				$template,
				$variables,
				$is_for_validation
			);
		} else {
			$this->print_template_engine_is_not_loaded_message();
		}

		// render the shortcodes.
		echo do_shortcode( (string) ob_get_clean() );

		return true;
	}

	protected function get_pages_amount(): int {
		return $this->pages_amount;
	}

	protected function get_card_data(): Post_Selection_Settings {
		return $this->settings;
	}

	/**
	 * @param array<string,mixed> $default_variables
	 * @param array<string,mixed> $custom_arguments
	 * @param \Psr\Container\ContainerInterface|null $container
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_custom_template_variables(
		string $instance_id,
		string $php_code,
		array $default_variables,
		array $custom_arguments,
		$container
	): array {
		$template_controller = static::eval_template_controller( $php_code );

		return static::get_custom_controller_variables(
			$template_controller,
			$instance_id,
			$default_variables,
			$custom_arguments,
			$container
		);
	}

	/**
	 * @param array<string,mixed> $default_variables
	 * @param array<string,mixed> $custom_arguments
	 * @param \Psr\Container\ContainerInterface|null $container
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_custom_validation_variables(
		string $instance_id,
		string $php_code,
		array $default_variables,
		array $custom_arguments,
		$container
	): array {
		$template_controller = static::eval_template_controller( $php_code );

		return static::get_custom_controller_validation_variables(
			$template_controller,
			$instance_id,
			$default_variables,
			$custom_arguments,
			$container
		);
	}

	/**
	 * @return mixed
	 */
	protected static function eval_template_controller( string $php_code ) {
		return eval_snippet(
			$php_code,
			array(
				// defined for back compatibility, as the old code may expect it.
				'_args'       => array(),
				'_pageNumber' => 0,
			),
			$error
		);
	}

	/**
	 * @param mixed $template_controller
	 * @param array<string,mixed> $default_variables
	 * @param array<string,mixed> $custom_arguments
	 * @param \Psr\Container\ContainerInterface|null $container
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_custom_controller_variables(
		$template_controller,
		string $instance_id,
		array $default_variables,
		array $custom_arguments,
		$container
	): array {
		if ( $template_controller instanceof Template_Controller ) {
			static::prepare_template_controller( $template_controller, $instance_id, $default_variables, $custom_arguments, $container );

			return $template_controller->get_variables();
		}

		return static::get_array_controller_variables( $template_controller );
	}

	/**
	 * @param mixed $template_controller
	 * @param array<string,mixed> $default_variables
	 * @param array<string,mixed> $custom_arguments
	 * @param \Psr\Container\ContainerInterface|null $container
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_custom_controller_validation_variables(
		$template_controller,
		string $instance_id,
		array $default_variables,
		array $custom_arguments,
		$container
	): array {
		if ( $template_controller instanceof Template_Controller ) {
			static::prepare_template_controller( $template_controller, $instance_id, $default_variables, $custom_arguments, $container );

			return $template_controller->get_variables_for_validation();
		}

		return static::get_array_controller_variables( $template_controller );
	}

	/**
	 * @param array<string,mixed> $default_variables
	 * @param array<string,mixed> $custom_arguments
	 * @param \Psr\Container\ContainerInterface|null $container
	 */
	protected static function prepare_template_controller(
		Template_Controller $template_controller,
		string $instance_id,
		array $default_variables,
		array $custom_arguments,
		$container
	): void {
		$template_controller->set_instance_id( $instance_id );
		$template_controller->set_default_variables( $default_variables );
		$template_controller->set_custom_arguments( $custom_arguments );
		$template_controller->set_container( $container );
	}

	/**
	 * Array return is allowed for back compatibility.
	 *
	 * @param mixed $template_controller
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_array_controller_variables( $template_controller ): array {
		if ( is_array( $template_controller ) ) {
			/**
			 * @var array<string,mixed> $template_controller
			 */
			return $template_controller;
		}

		return array();
	}

	/**
	 * @return string[]
	 */
	protected static function get_system_variable_names(): array {
		return array(
			'_card', // for back compatibility.
			Hard_Post_Selection_Cpt::variable_name(),
		);
	}
}
