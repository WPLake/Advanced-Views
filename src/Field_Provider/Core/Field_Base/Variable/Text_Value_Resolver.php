<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable;

defined( 'ABSPATH' ) || exit;

trait Text_Value_Resolver {
	/**
	 * @template T
	 *
	 * @param T $default_value
	 *
	 * @return string|T
	 */
	protected static function resolve_text_value( string $text, $default_value ) {
		$is_filled = strlen( $text ) > 0;

		return $is_filled ?
			$text :
			$default_value;
	}

	/**
	 * For texts stored entity-encoded, to avoid double encoding in the template.
	 *
	 * @template T
	 *
	 * @param T $default_value
	 *
	 * @return string|T
	 */
	protected static function resolve_decoded_value( string $text, $default_value ) {
		$decoded_text = html_entity_decode( $text, ENT_QUOTES );

		return self::resolve_text_value( $decoded_text, $default_value );
	}
}
