<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Source\Layout_Source;
use Org\Wplake\Advanced_Views\Bridge\Controllers\Request_Controller;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Field_Value\Item_Field_Reader;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Variables\Multi\Multi_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Variables\Single\Single_Variable_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_REST_Request;


/**
 * A Layout prepared for a single render or response: it holds the render state and delegates the jobs.
 */
final class Layout_Instance extends Instance {
	private Layout_Settings $layout_settings;
	private Item_Field_Reader $field_reader;
	private Single_Variable_Builder $single_variable_builder;
	private Multi_Variable_Builder $multi_variable_builder;
	private Template_Renderer $template_renderer;
	private Layout_Source $source;

	public function __construct(
		Item_Field_Reader $field_reader,
		Single_Variable_Builder $single_variable_builder,
		Multi_Variable_Builder $multi_variable_builder,
		Template_Renderer $template_renderer,
		Layout_Settings $layout_settings,
		Layout_Source $source,
		Html_Renderer $html_renderer,
		Logger $logger,
		string $classes = ''
	) {
		parent::__construct(
			$layout_settings,
			$html_renderer,
			$logger,
			$classes
		);

		$this->layout_settings        = $layout_settings;
		$this->field_reader           = $field_reader;
		$this->single_variable_builder   = $single_variable_builder;
		$this->multi_variable_builder = $multi_variable_builder;
		$this->template_renderer      = $template_renderer;
		$this->source                 = $source;
	}

	/**
	 * @return array<int|string,mixed>
	 */
	public function get_ajax_response( string $php_code = '' ): array {
		$php_variables = $this->get_settings()->php_variables;

		return parent::get_ajax_response( $php_variables );
	}

	/**
	 * @return array<int|string,mixed>
	 */
	public function get_rest_api_response( WP_REST_Request $wprest_request, string $php_code = '' ): array {
		$php_variables = $this->get_settings()->php_variables;

		return parent::get_rest_api_response( $wprest_request, $php_variables );
	}

	public function get_field_reader(): Item_Field_Reader {
		return $this->field_reader;
	}

	public function get_source(): Layout_Source {
		return $this->source;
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

	public function get_settings(): Layout_Settings {
		return $this->layout_settings;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids(): array {
		return $this->source->get_item_ids();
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
		if ( ! $is_for_validation ) {
			$item_ids    = $this->get_item_ids();
			$items_count = count( $item_ids );

			return $this->template_renderer->is_empty_render(
				$this->layout_settings,
				$variables,
				$items_count
			);
		}

		return false;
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
		$builder   = $this->get_variable_builder();

		if ( $is_for_validation ) {
			return $builder->build_for_validation(
				$this,
				$classes,
				$container
			);
		}

		return $builder->build(
			$this,
			$classes,
			$custom_arguments,
			$container
		);
	}

	/**
	 * @return Multi_Variable_Builder|Single_Variable_Builder
	 */
	protected function get_variable_builder() {
		return $this->layout_settings->is_multiple() ?
			$this->multi_variable_builder :
			$this->single_variable_builder;
	}

	protected function get_controller_label(): string {
		return 'Layout';
	}

	/**
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	protected function get_ajax_response_args( $controller ): array {
		if ( $controller instanceof Request_Controller ) {
			$container = $this->get_container();
			$controller->set_container( $container );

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
			$container = $this->get_container();
			$controller->set_container( $container );

			return $controller->get_rest_api_response( $wprest_request );
		}

		return array();
	}
}
