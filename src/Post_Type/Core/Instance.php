<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer_Base;
use Closure;
use Throwable;
use WP_REST_Request;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Utils\eval_snippet;
use function Org\Wplake\Advanced_Views\Utils\invoke_with_catch;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

defined( 'ABSPATH' ) || exit;

abstract class Instance {
	private Cpt_Settings $cpt_settings;
	private string $classes;
	protected Html_Renderer $html_renderer;
	protected Logger $logger;

	public function __construct( Cpt_Settings $cpt_settings, Html_Renderer $html_renderer, Logger $logger, string $classes = '' ) {
		$this->cpt_settings  = $cpt_settings;
		$this->classes       = $classes;
		$this->html_renderer = $html_renderer;
		$this->logger        = $logger;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_ajax_response( string $php_code = '' ): array {
		$controller = eval_snippet( $php_code, array() );

		return $this->resolve_controller_result(
			$controller,
			fn() => $this->get_ajax_response_args( $controller )
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_rest_api_response( WP_REST_Request $wprest_request, string $php_code = '' ): array {
		$controller = eval_snippet( $php_code, array() );

		return $this->resolve_controller_result(
			$controller,
			fn() => $this->get_rest_api_response_args( $wprest_request, $controller )
		);
	}

	public function get_markup_validation_error(): string {
		$twig_variables_for_validation = $this->get_template_variables( true );

		$template = $this->get_template();

		ob_start();
		$this->render_template(
			$template,
			$twig_variables_for_validation,
			true
		);
		$html = (string) ob_get_clean();

		return Template_Renderer_Base::extract_error_message( $html );
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_template_variables_for_validation(): array {
		return $this->get_template_variables( true );
	}

	abstract protected function get_controller_label(): string;

	/**
	 * @return array<string,mixed>
	 */
	abstract protected function get_template_variables( bool $is_for_validation = false ): array;

	/**
	 * @param array<string,mixed> $variables
	 */
	abstract protected function render_template(
		string $template,
		array $variables,
		bool $is_for_validation = false
	): bool;

	/**
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	abstract protected function get_ajax_response_args( $controller ): array;

	/**
	 * @param mixed $controller
	 *
	 * @return array<string,mixed>
	 */
	abstract protected function get_rest_api_response_args( WP_REST_Request $wprest_request, $controller ): array;

	/**
	 * @param mixed $controller the eval_snippet() result.
	 *
	 * @return array<string,mixed>
	 */
	protected function resolve_controller_result( $controller, Closure $use_controller ): array {
		$result = $controller instanceof Throwable ?
			$controller :
			invoke_with_catch( $use_controller );

		if ( ! $result instanceof Throwable ) {
			return arr( $result );
		}

		$this->log_controller_error( $result );

		return array();
	}

	protected function log_controller_error( Throwable $error ): void {
		$label   = $this->get_controller_label();
		$message = sprintf( "%s controller couldn't be executed", $label );

		$unique_id     = $this->cpt_settings->get_unique_id( true );
		$error_message = $error->getMessage();
		$line          = $error->getLine();
		$context       = array(
			'unique_id' => $unique_id,
			'error'     => $error_message,
			'line'      => $line,
		);

		$this->logger->warning( $message, $context );
	}

	protected function get_classes(): string {
		$is_own_classes_filled = strlen( $this->classes ) > 0;
		$is_css_classes_filled = strlen( $this->cpt_settings->css_classes ) > 0;

		$classes  = '';
		$classes .= $is_own_classes_filled ?
			sprintf( '%s ', $this->classes ) :
			'';
		$classes .= $is_css_classes_filled ?
			sprintf( '%s ', $this->cpt_settings->css_classes ) :
			'';

		return $classes;
	}

	protected function get_template(): string {
		return trim( $this->cpt_settings->get_markup() );
	}

	/**
	 * @return \Psr\Container\ContainerInterface|null
	 */
	protected function get_container() {
		$container = Plugin::apply_filters(
			array(
				'advanced_views/container',
				'acf_views/container',
			),
			null
		);

		$is_container = is_object( $container ) &&
						is_a( $container, '\Psr\Container\ContainerInterface' );

		if ( $is_container ) {
			return $container;
		}

		return null;
	}

	protected function print_template_engine_is_not_loaded_message(): void {
		$paragraph = $this->compose_engine_not_loaded_message();

		$this->html_renderer->print_html( $paragraph );
	}

	protected function compose_engine_not_loaded_message(): Html_Tag {
		// translators: %s is the template engine name.
		$message_template = __( '%s template engine is not available (PHP >= 8.2.0 is required).', 'acf-views' );
		$engine_name      = ucfirst( $this->cpt_settings->template_engine );
		$message          = sprintf( $message_template, $engine_name );

		$attributes = array(
			'style' => array( 'color' => 'red' ),
		);

		return tag( 'p' )
			->attributes( $attributes )
			->content( $message );
	}
}
