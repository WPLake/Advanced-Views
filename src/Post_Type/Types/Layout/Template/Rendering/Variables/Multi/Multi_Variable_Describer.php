<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Multi;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Context\Variable_Description;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\System_Variable_Describer;

/**
 * Describes the template variables of a Layout that displays multiple items.
 */
final class Multi_Variable_Describer {
	/**
	 * @return array<string,Variable_Description>
	 */
	public static function describe_variables( Layout_Settings $layout_settings ): array {
		$items_descriptions = self::describe_items_variables( $layout_settings );
		$item_description   = sprintf(
			'Field data of a single %s, according to the Layout settings.',
			$layout_settings->item_type
		);

		$system_descriptions = System_Variable_Describer::describe_system_variables(
			$layout_settings,
			$items_descriptions
		);
		$item_descriptions   = array(
			$layout_settings->item_type => Variable_Description::object()
				->description( $item_description ),
		);

		return array_merge( $system_descriptions, $item_descriptions );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function describe_items_variables( Layout_Settings $layout_settings ): array {
		$items_variable  = $layout_settings->get_items_variable();
		$ids_description = sprintf( 'IDs of the %s.', $items_variable );
		$items_keys      = array(
			'ids' => Variable_Description::list()
				->description( $ids_description ),
		);

		return array(
			$items_variable => Variable_Description::object()
				->description( 'Items of the Layout.' )
				->nested( $items_keys ),
			'load_item'     => Variable_Description::function()
				->description( 'Takes an item ID and loads the fields of that item according to the Layout settings.' ),
		);
	}
}
