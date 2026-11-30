<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use DateTime;
use Org\Wplake\Advanced_Views\Bridge\Controllers\Request_Controller;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Source_Mapper;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Source_Mapper_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variable_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_REST_Request;


/**
 * A Layout prepared for a single render or response: it holds the render state and delegates the jobs.
 */
class Layout_Instance extends Instance {
	private Layout_Settings $layout_settings;
	private Field_Provider_Cluster $provider_cluster;
	private Variable_Builder $variables_builder;
	private Template_Renderer $template_renderer;
	private Source_Mapper_Provider $source_mapper_provider;
	private Layout_Source $source;
	/**
	 * Used e.g. for inner Views or Pods Blocks
	 *
	 * @var array<string|int,mixed>|null
	 */
	private ?array $local_data;

	/**
	 * @param array<string|int,mixed>|null $local_data
	 */
	public function __construct(
		Field_Provider_Cluster $provider_cluster,
		Variable_Builder $variables_builder,
		Template_Renderer $template_renderer,
		Source_Mapper_Provider $source_mapper_provider,
		string $twig_template,
		Layout_Settings $layout_settings,
		Layout_Source $source,
		Html_Renderer $html_renderer,
		string $classes = '',
		?array $local_data = null
	) {
		parent::__construct(
			$layout_settings,
			$twig_template,
			$html_renderer,
			$classes
		);

		$this->layout_settings        = $layout_settings;
		$this->provider_cluster       = $provider_cluster;
		$this->variables_builder      = $variables_builder;
		$this->template_renderer      = $template_renderer;
		$this->source_mapper_provider = $source_mapper_provider;
		$this->source                 = $source;
		$this->local_data             = $local_data;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_ajax_response( string $php_code = '' ): array {
		$php_variables = $this->get_view_data()->php_variables;

		return parent::get_ajax_response( $php_variables );
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_rest_api_response( WP_REST_Request $wprest_request, string $php_code = '' ): array {
		$php_variables = $this->get_view_data()->php_variables;

		return parent::get_rest_api_response( $wprest_request, $php_variables );
	}

	/**
	 * @return mixed
	 */
	public function get_field_value(
		Field_Settings $field_settings,
		Field_Meta $field_meta,
		?Item_Settings $item_settings = null,
		bool $is_formatted = false
	) {
		return $this->provider_cluster->get_field_value(
			$field_settings,
			$field_meta,
			$this->source,
			$item_settings,
			$is_formatted,
			$this->local_data
		);
	}

	public function convert_string_to_date_time( Field_Meta $field_meta, string $value ): ?DateTime {
		return $this->provider_cluster->convert_string_to_date_time( $field_meta, $value );
	}

	public function get_source(): Layout_Source {
		return $this->source;
	}

	public function with_source( Layout_Source $source ): self {
		$instance         = clone $this;
		$instance->source = $source;

		return $instance;
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 */
	public function render(
		array $custom_arguments = array()
	): ?string {
		$template = $this->get_template();

		$twig_variables = $this->get_template_variables( false, $custom_arguments );

		ob_start();
		$is_rendered = $this->render_template( $template, $twig_variables );
		$html        = (string) ob_get_clean();

		// shortcode support (necessary for the relationship field with the Field Layout option and others).
		return $is_rendered ?
			do_shortcode( $html ) :
			null;
	}

	public function get_view_data(): Layout_Settings {
		return $this->layout_settings;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids(): array {
		$source_mapper = $this->source_mapper_provider->resolve_source_mapper( $this->layout_settings->item_type );

		return $source_mapper instanceof Source_Mapper ?
			$source_mapper->get_item_ids( $this->source ) :
			array();
	}

	/**
	 * @param array<string,mixed> $variables
	 */
	protected function render_template(
		string $template,
		array $variables,
		bool $is_for_validation = false
	): bool {
		$is_empty_render = $this->is_render_empty( $variables, $is_for_validation );

		if ( ! $is_empty_render ) {
			$this->print_template( $template, $variables, $is_for_validation );

			return true;
		}

		// do not render, as Twig saves template in cache
		// so if it's first, then it'll use the empty one for all next calls of this view.
		return false;
	}

	/**
	 * @param array<string,mixed> $variables
	 */
	protected function is_render_empty( array $variables, bool $is_for_validation ): bool {
		// the validation renders fake data, it must never be skipped.
		if ( $is_for_validation ) {
			return false;
		}

		$item_ids    = $this->get_item_ids();
		$items_count = count( $item_ids );

		return $this->template_renderer->is_empty_render(
			$this->layout_settings,
			$variables,
			$items_count
		);
	}

	/**
	 * @param array<string,mixed> $variables
	 */
	protected function print_template( string $template, array $variables, bool $is_for_validation ): void {
		$is_printed = $this->template_renderer->print(
			$this->layout_settings,
			$template,
			$variables,
			$is_for_validation
		);

		if ( ! $is_printed ) {
			$this->print_template_engine_is_not_loaded_message();
		}
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected function get_template_variables(
		bool $is_for_validation = false,
		array $custom_arguments = array()
	): array {
		$classes   = $this->get_classes();
		$container = $this->get_container();

		if ( $is_for_validation ) {
			return $this->variables_builder->build_for_validation(
				$this,
				$classes,
				$container
			);
		}

		return $this->variables_builder->build(
			$this,
			$classes,
			$custom_arguments,
			$container
		);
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
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	protected function get_rest_api_response_args( WP_REST_Request $wprest_request, $controller ): array {
		if ( $controller instanceof Request_Controller ) {
			$controller->set_container( $this->get_container() );

			return $controller->get_rest_api_response( $wprest_request );
		}

		return array();
	}
}
