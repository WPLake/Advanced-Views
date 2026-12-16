<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Web_Component\Cpt_Component_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;

final class Layout_Template_Generator {
	private Layout_Builder $layout_builder;
	private Cpt_Component_Renderer $renderer;

	public function __construct( Layout_Builder $layout_builder, Cpt_Component_Renderer $renderer ) {
		$this->layout_builder = $layout_builder;
		$this->renderer       = $renderer;
	}

	public function generate_default_template( Layout_Settings $layout_settings ): string {
		$root = $this->layout_builder->compose_layout( $layout_settings );

		return $this->renderer->render_component( $root );
	}
}
