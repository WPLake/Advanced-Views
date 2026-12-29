<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\JavaScript;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Frontend_Library;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Library_Container;

final class Library_Meta_Composer {
	private Library_Container $library_container;

	public function __construct( Library_Container $library_container ) {
		$this->library_container = $library_container;
	}

	/**
	 * @param array<string,array<string,string>> $libraries_pieces auto-discover name => pieces
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function compose_libraries_meta( array $libraries_pieces ): array {
		$libraries_meta = array();
		$libraries      = $this->library_container->get_all();

		foreach ( $libraries as $library ) {
			$name       = $library->get_auto_discover_name();
			$pieces     = $libraries_pieces[ $name ] ?? array();
			$has_pieces = count( $pieces ) > 0;

			if ( $has_pieces ) {
				$libraries_meta[] = self::compose_library_meta( $library, $pieces );
			}
		}

		return $libraries_meta;
	}

	/**
	 * @param array<string,string> $pieces name => code
	 *
	 * @return array<string,mixed>
	 */
	protected static function compose_library_meta( Frontend_Library $library, array $pieces ): array {
		$name        = $library->get_auto_discover_name();
		$meta        = $library::get_meta();
		$piece_names = array_keys( $pieces );

		$library_meta = array(
			'name'              => $name,
			'version'           => $meta->version,
			'short_description' => $meta->short_description,
			'pieces'            => $piece_names,
		);

		// the plugin's own libraries without a dedicated repo have no link.
		$has_url = strlen( $meta->url ) > 0;

		if ( $has_url ) {
			$library_meta['url'] = $meta->url;
		}

		return $library_meta;
	}
}
