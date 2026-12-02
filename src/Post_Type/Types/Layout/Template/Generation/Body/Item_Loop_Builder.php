<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Class_Generator;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\Loop_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Assignment_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Item_Loop_Builder {
	/**
	 * Each item is loaded lazily (its fields are exposed under the item variable), so the ids can be filtered above the loop.
	 *
	 * @param IF_Token[] $rows
	 */
	public static function compose_item_loop( Token_Factory $token_factory, Layout_Settings $layout_settings, array $rows ): Loop_Token {
		$layout_name    = Hard_Layout_Cpt::variable_name();
		$items_variable = $layout_settings->get_items_variable();

		$ids_var         = $token_factory
			->variable( $layout_name )
			->add_item_path( $items_variable )
			->add_item_path( 'ids' );
		$item_id_var     = self::compose_item_id_variable( $token_factory, $layout_settings );
		$item_assignment = self::compose_item_assignment( $token_factory, $layout_settings );

		$item_attributes = self::generate_item_attributes( $layout_settings );
		$item_wrapper    = tag( 'div' )
			->attributes( $item_attributes )
			->content( ...$rows );

		$loop_body = array(
			$item_assignment,
			$item_wrapper,
		);

		return $token_factory
			->loop()
			->set_source_variable( $ids_var )
			->set_item_variable( $item_id_var )
			->set_body( $loop_body );
	}

	protected static function compose_item_id_variable( Token_Factory $token_factory, Layout_Settings $layout_settings ): Variable_Token {
		$item_id_name = sprintf( '%s_id', $layout_settings->item_type );

		return $token_factory->variable( $item_id_name );
	}

	protected static function compose_item_assignment( Token_Factory $token_factory, Layout_Settings $layout_settings ): Assignment_Token {
		$layout_name = Hard_Layout_Cpt::variable_name();

		$item_id_var     = self::compose_item_id_variable( $token_factory, $layout_settings );
		$load_fields_var = $token_factory
			->variable( $layout_name )
			->add_item_path( 'load_fields' );
		$load_fields     = $token_factory
			->closure( $load_fields_var )
			->set_arguments( array( $item_id_var ) );
		$item_variable   = $token_factory->variable( $layout_settings->item_type );

		return $token_factory
			->assignment()
			->set_variable( $item_variable )
			->set_value( $load_fields );
	}

	/**
	 * @return array<string,string>
	 */
	protected static function generate_item_attributes( Layout_Settings $layout_settings ): array {
		$item_class = Class_Generator::generate_item_class( $layout_settings );
		$has_class  = strlen( $item_class ) > 0;

		return $has_class ?
			array( 'class' => $item_class ) :
			array();
	}
}
