<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\Blade;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Escaping\Html_Escaper;
use Org\Wplake\Advanced_Views\Optional_Vendors\Jenssegers\Blade\Blade as Blade_Engine;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Template_Engine;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;

final class Blade_Template_Engine implements Template_Engine {
	/**
	 * The bundled illuminate/view version: the package provides none itself. A test keeps it in sync with the vendor.
	 */
	const VERSION = '11.7.0';

	private Logger $logger;
	private Settings_Storage $settings;
	private Html_Renderer $html_renderer;
	private Html_Escaper $escaper;

	public function __construct( Logger $logger, Settings_Storage $settings, Html_Renderer $html_renderer, Html_Escaper $escaper ) {
		$this->logger        = $logger;
		$this->settings      = $settings;
		$this->html_renderer = $html_renderer;
		$this->escaper       = $escaper;
	}

	public function get_name(): string {
		return 'blade';
	}

	public function get_label(): string {
		// the Blade vendor is loaded only on PHP >= 8.2.
		return class_exists( Blade_Engine::class ) ?
			__( 'Blade', 'acf-views' ) :
			__( 'Blade (not available, PHP < 8.2)', 'acf-views' );
	}

	public function get_version(): ?string {
		return class_exists( Blade_Engine::class ) ?
			self::VERSION :
			null;
	}

	public function create_renderer( string $render_folder ): Template_Renderer {
		$filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		return new Blade_Renderer(
			$render_folder,
			$this->logger,
			$this->settings,
			$filesystem,
			$this->html_renderer
		);
	}

	public function create_integration(): Template_Integration {
		return new Blade_Integration();
	}

	public function create_token_factory(): Token_Factory {
		return new Blade_Tokens( Blade_Printer::class, $this->escaper );
	}
}
