<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\Twig;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Escaping\Html_Escaper;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Template_Engine;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Vendors\Twig\Environment;

class Twig_Template_Engine implements Template_Engine {
	const NAME = 'twig';

	protected Logger $logger;
	protected Settings_Storage $settings;
	protected Html_Renderer $html_renderer;
	protected Html_Escaper $escaper;

	public function __construct( Logger $logger, Settings_Storage $settings, Html_Renderer $html_renderer, Html_Escaper $escaper ) {
		$this->logger        = $logger;
		$this->settings      = $settings;
		$this->html_renderer = $html_renderer;
		$this->escaper       = $escaper;
	}

	public function get_name(): string {
		return self::NAME;
	}

	public function get_label(): string {
		return __( 'Twig', 'acf-views' );
	}

	public function get_version(): ?string {
		return Environment::VERSION;
	}

	public function create_renderer( string $render_folder ): Template_Renderer {
		$filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		return new Twig_Renderer(
			$render_folder,
			$this->logger,
			$this->settings,
			$filesystem,
			$this->html_renderer
		);
	}

	public function create_integration(): Template_Integration {
		return new Twig_Integration();
	}

	public function create_token_factory(): Token_Factory {
		return new Twig_Tokens( Twig_Printer::class, $this->escaper );
	}
}
