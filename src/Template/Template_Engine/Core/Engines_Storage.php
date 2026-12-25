<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory_Storage;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\File_Template_Renderer_Base;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer_Storage;

final class Engines_Storage implements
	Template_Integration_Storage,
	Token_Factory_Storage,
	Template_Renderer_Storage {
	/**
	 * @var array<string, Template_Engine>
	 */
	private array $engines;
	/**
	 * @var array<string, Template_Renderer|null>
	 */
	private array $renderers;
	/**
	 * @var array<string, Token_Factory>
	 */
	private array $token_factories;
	/**
	 * @var array<string, Template_Integration>
	 */
	private array $integrations;
	private Template_Engine $fallback_engine;
	private string $render_folder;

	/**
	 * @param Template_Engine[] $engines
	 */
	public function __construct( array $engines, Template_Engine $fallback_engine, string $render_folder ) {
		$this->engines         = array();
		$this->renderers       = array();
		$this->token_factories = array();
		$this->integrations    = array();
		$this->fallback_engine = $fallback_engine;
		$this->render_folder   = $render_folder;

		foreach ( $engines as $engine ) {
			$name = $engine->get_name();

			$this->engines[ $name ] = $engine;
		}
	}

	public function resolve_renderer( string $name ): ?Template_Renderer {
		if ( ! key_exists( $name, $this->renderers ) ) {
			$this->renderers[ $name ] = $this->make_renderer( $name );
		}

		return $this->renderers[ $name ];
	}

	public function resolve_token_factory( string $template_engine ): Token_Factory {
		if ( key_exists( $template_engine, $this->engines ) ) {
			return $this->get_engine_token_factory( $template_engine );
		}

		return $this->get_fallback_token_factory();
	}

	public function resolve_integration( string $template_engine ): ?Template_Integration {
		return key_exists( $template_engine, $this->engines ) ?
			$this->get_engine_integration( $template_engine ) :
			null;
	}

	/**
	 * @return array<string,Template_Integration>
	 */
	public function get_integrations(): array {
		foreach ( array_keys( $this->engines ) as $name ) {
			$this->resolve_integration( $name );
		}

		return $this->integrations;
	}

	public function get_versioned_label( string $template_engine ): string {
		if ( key_exists( $template_engine, $this->engines ) ) {
			$engine  = $this->engines[ $template_engine ];
			$label   = $engine->get_label();
			$version = $engine->get_version();

			return is_string( $version ) ?
				sprintf( '%s v%s', $label, $version ) :
				$label;
		}

		return $template_engine;
	}

	/**
	 * @return array<string,string>
	 */
	public function get_choices(): array {
		$choices = array();

		foreach ( $this->engines as $engine ) {
			$name = $engine->get_name();

			$choices[ $name ] = $engine->get_label();
		}

		return $choices;
	}

	/**
	 * @return string[] engine names
	 */
	public function get_available_engines(): array {
		// an engine without a renderer can't be used on this site.
		$engines = array_filter(
			array_keys( $this->engines ),
			function ( string $name ): bool {
				return null !== $this->resolve_renderer( $name );
			}
		);

		return array_values( $engines );
	}

	/**
	 * @param string[] $engines engine names
	 *
	 * @return string[]
	 */
	public function get_versioned_labels( array $engines ): array {
		return array_map(
			function ( string $name ): string {
				return $this->get_versioned_label( $name );
			},
			$engines
		);
	}

	protected function make_renderer( string $name ): ?Template_Renderer {
		return key_exists( $name, $this->engines ) ?
			$this->create_available_renderer( $name ) :
			null;
	}

	protected function create_available_renderer( string $name ): ?Template_Renderer {
		$renderer = $this->engines[ $name ]->create_renderer( $this->render_folder );

		// not every file renderer is guaranteed to be available (e.g. Blade requires PHP >= 8.2.0).
		$is_available = ! ( $renderer instanceof File_Template_Renderer_Base ) ||
						$renderer->is_available();

		return $is_available ?
			$renderer :
			null;
	}

	protected function get_engine_token_factory( string $template_engine ): Token_Factory {
		if ( ! key_exists( $template_engine, $this->token_factories ) ) {
			$this->token_factories[ $template_engine ] = $this->engines[ $template_engine ]->create_token_factory();
		}

		return $this->token_factories[ $template_engine ];
	}

	protected function get_fallback_token_factory(): Token_Factory {
		$fallback_name = $this->fallback_engine->get_name();

		return key_exists( $fallback_name, $this->engines ) ?
			$this->resolve_token_factory( $fallback_name ) :
			$this->fallback_engine->create_token_factory();
	}

	protected function get_engine_integration( string $template_engine ): Template_Integration {
		if ( ! key_exists( $template_engine, $this->integrations ) ) {
			$this->integrations[ $template_engine ] = $this->engines[ $template_engine ]->create_integration();
		}

		return $this->integrations[ $template_engine ];
	}
}
