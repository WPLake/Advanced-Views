<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Common_Argument;

defined( 'ABSPATH' ) || exit;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arrayOrNull;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Parses the (normalized) shortcode attrs of a Layout into the Common_Arguments.
 */
final class Argument_Parser {
	/**
	 * @param array<string,mixed> $attrs
	 */
	public function parse_common_arguments( array $attrs ): Common_Arguments {
		$classes          = string( $attrs, 'class' );
		$custom_arguments = self::parse_custom_arguments( $attrs );
		// for inner Views.
		$local_data = arrayOrNull( $attrs, 'local-data' );

		return ( new Common_Arguments() )
			->set_classes( $classes )
			->set_custom_arguments( $custom_arguments )
			->set_local_data( $local_data );
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return mixed[]
	 */
	protected static function parse_custom_arguments( array $attrs ): array {
		$custom_arguments = $attrs['custom-arguments'] ?? '';

		// can be an array, if called from Bridge.
		if ( is_string( $custom_arguments ) ) {
			return wp_parse_args( $custom_arguments );
		}

		return is_array( $custom_arguments ) ?
			$custom_arguments :
			array();
	}
}
