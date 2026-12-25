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
use ReflectionClass;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

final class Blade_Template_Engine implements Template_Engine {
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
			self::get_package_version() :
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

	// the package has no version constant, so it's read from the Composer's metadata of its vendor folder.
	protected static function get_package_version(): ?string {
		$reflection    = new ReflectionClass( Blade_Engine::class );
		$blade_file    = (string) $reflection->getFileName();
		$vendor_folder = dirname( $blade_file, 4 );
		$packages_file = sprintf( '%s/composer/installed.php', $vendor_folder );
		$packages      = require $packages_file;
		$version       = stringOrNull(
			$packages,
			'versions',
			'illuminate/view',
			'pretty_version'
		);

		return is_string( $version ) ?
			ltrim( $version, 'v' ) :
			null;
	}
}
