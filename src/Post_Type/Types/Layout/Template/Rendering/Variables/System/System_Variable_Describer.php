<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Context\Variable_Description;

/**
 * Describes the system variables of a Layout (the ones available under the reserved names).
 */
final class System_Variable_Describer {
	/**
	 * @param array<string,Variable_Description> $items_descriptions Empty for the Single format
	 *
	 * @return array<string,Variable_Description>
	 */
	public static function describe_system_variables( Layout_Settings $layout_settings, array $items_descriptions = array() ): array {
		$system_keys = self::get_system_keys( $layout_settings );
		$nested_keys = array_merge( $system_keys, $items_descriptions );

		return array(
			Hard_Layout_Cpt::variable_name() => Variable_Description::object()
				->description( 'Layout system data.' )
				->nested( $nested_keys ),
		);
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_system_keys( Layout_Settings $layout_settings ): array {
		$system_keys = array(
			'classes' => Variable_Description::string()
				->description( 'Extra CSS classes of the Layout.' ),
			'id'      => Variable_Description::string()
				->description( 'Layout ID.' ),
		);
		$is_single   = ! $layout_settings->is_multiple();

		if ( $is_single ) {
			$system_keys['object_id'] = Variable_Description::string()
				->description( 'ID of the source object, with hyphens in place of underscores (e.g. term-6).' );
		}

		return $system_keys;
	}
}
