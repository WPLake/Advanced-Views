<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Web_Component\Cpt_Component_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Item_Loop_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Row_List_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Composite_Attribute;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory_Storage;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Layout_Builder {
	private Row_List_Builder $row_list_builder;
	private Token_Factory_Storage $token_factory_storage;

	public function __construct( Row_List_Builder $row_list_builder, Token_Factory_Storage $token_factory_storage ) {
		$this->row_list_builder      = $row_list_builder;
		$this->token_factory_storage = $token_factory_storage;
	}

	public function compose_layout( Layout_Settings $layout_settings ): Html_Tag {
		$token_factory = $this->token_factory_storage->resolve_token_factory( $layout_settings->template_engine );

		$root_class = self::generate_root_class( $token_factory, $layout_settings );
		$content    = $this->compose_content( $token_factory, $layout_settings );

		return Cpt_Component_Factory::create_web_component( $layout_settings, $content )
			->attributes( array( 'class' => $root_class ) );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_content( Token_Factory $token_factory, Layout_Settings $layout_settings ): array {
		$rows = $this->row_list_builder->compose_rows( $layout_settings );

		if ( $layout_settings->is_multiple() ) {
			$items_loop = Item_Loop_Builder::compose_item_loop( $token_factory, $layout_settings, $rows );

			return array( $items_loop );
		}

		return $rows;
	}

	protected static function generate_root_class( Token_Factory $token_factory, Layout_Settings $layout_settings ): Composite_Attribute {
		$parts = $layout_settings->is_classes_generation_enabled() ?
			self::resolve_root_parts( $token_factory, $layout_settings ) :
			array();

		return compose_attribute( $parts );
	}

	/**
	 * @return array<int,string|Variable_Token>
	 */
	protected static function resolve_root_parts( Token_Factory $token_factory, Layout_Settings $layout_settings ): array {
		$bem_name      = $layout_settings->get_bem_name();
		$variable_name = Hard_Layout_Cpt::variable_name();
		$parts         = array(
			$token_factory
				->variable( $variable_name )
				->add_item_path( 'classes' ),
			$bem_name,
		);

		// not necessary if the bemName is defined.
		$is_id_required = ! $layout_settings->has_unique_bem_name();

		if ( $is_id_required ) {
			$parts[] = sprintf( ' %s--id--', $bem_name );
			$parts[] = $token_factory
				->variable( $variable_name )
				->add_item_path( 'id' );
		}

		$parts[] = sprintf( ' %s--object-id--', $bem_name );
		$parts[] = $token_factory
			->variable( $variable_name )
			->add_item_path( 'object_id' );

		return $parts;
	}
}
