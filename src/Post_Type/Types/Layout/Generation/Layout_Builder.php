<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Markup\Layout_Class_Generator;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Web_Component\Cpt_Component_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Row\Policy\Row_Planner;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory_Storage;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Layout_Builder {
	private Row_Planner $row_planner;
	private Token_Factory_Storage $token_factory_storage;

	public function __construct( Row_Planner $row_planner, Token_Factory_Storage $token_factory_storage ) {
		$this->row_planner           = $row_planner;
		$this->token_factory_storage = $token_factory_storage;
	}

	public function compose_layout( Layout_Settings $layout_settings ): Html_Tag {
		$token_factory = $this->token_factory_storage->resolve_token_factory( $layout_settings->template_engine );

		$layout_name = Hard_Layout_Cpt::variable_name();
		$variable    = $token_factory->variable( $layout_name );
		$root_class  = Layout_Class_Generator::generate_root_class( $layout_settings, $variable );
		$content     = $this->compose_content( $token_factory, $layout_settings );

		return Cpt_Component_Factory::create_web_component( $layout_settings, $content )
			->attributes( array( 'class' => $root_class ) );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_content( Token_Factory $token_factory, Layout_Settings $layout_settings ): array {
		$rows = $this->row_planner->compose_rows( $layout_settings );

		if ( $layout_settings->is_multiple() ) {
			$items_loop = Item_Loop_Builder::compose_item_loop( $token_factory, $layout_settings, $rows );

			return array( $items_loop );
		}

		return $rows;
	}
}
