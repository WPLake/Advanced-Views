<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Multi;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Field_Variable_Describer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\System_Variable_Describer;

/**
 * Describes the template variables of a Layout that displays multiple items.
 */
final class Multi_Variable_Describer {
	private Field_Variable_Describer $field_variable_describer;

	public function __construct( Field_Variable_Describer $field_variable_describer ) {
		$this->field_variable_describer = $field_variable_describer;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_variables( Layout_Settings $layout_settings ): array {
		$items_descriptions = $this->describe_items_variables( $layout_settings );

		return System_Variable_Describer::describe_system_variables( $layout_settings, $items_descriptions );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function describe_items_variables( Layout_Settings $layout_settings ): array {
		$items_variable  = $layout_settings->get_items_variable();
		$ids_description = sprintf( 'IDs of the %s.', $items_variable );
		$fields_keys     = $this->field_variable_describer->describe_fields_variables( $layout_settings );
		$items_keys      = array(
			'ids' => Variable_Description::list()
				->description( $ids_description ),
		);

		return array(
			$items_variable => Variable_Description::object()
				->description( __( 'Items of the Layout.', 'acf-views' ) )
				->nested( $items_keys ),
			'load_item'     => Variable_Description::function()
				->description( __( 'Takes an item ID and loads the fields of that item according to the Layout settings.', 'acf-views' ) )
				->nested( $fields_keys ),
		);
	}
}
