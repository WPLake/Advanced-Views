<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\PHP;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Escaping\Html_Escaper;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Template_Engine;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;

final class PHP_Template_Engine implements Template_Engine {
	const NAME = 'php';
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
		return self::NAME;
	}

	public function get_label(): string {
		return __( 'PHP', 'acf-views' );
	}

	public function get_version(): ?string {
		return PHP_VERSION;
	}

	public function create_renderer( string $render_folder ): Template_Renderer {
		return new PHP_Renderer( $this->logger, $this->settings, $this->html_renderer );
	}

	public function create_integration(): Template_Integration {
		return new PHP_Integration();
	}

	public function create_token_factory(): Token_Factory {
		return new PHP_Tokens( PHP_Printer::class, $this->escaper );
	}
}
