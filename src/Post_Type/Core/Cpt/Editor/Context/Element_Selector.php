<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context;

defined( 'ABSPATH' ) || exit;

/**
 * Selectors of the edit screen's elements.
 */
final class Element_Selector {
	public static function resolve_field_selector( string $field_name ): string {
		return sprintf( '.acf-field[data-name="%s"]', $field_name );
	}

	public static function resolve_input_selector( string $field_name ): string {
		$field_selector = self::resolve_field_selector( $field_name );

		return sprintf( '%s .acf-input', $field_selector );
	}

	public static function resolve_box_selector( string $box_id ): string {
		return sprintf( '#%s .inside', $box_id );
	}
}
