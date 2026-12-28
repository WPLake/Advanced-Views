<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\Template;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Context\Variable_Description;

final class Variable_Describer {
	/**
	 * @param array<string,Variable_Description> $descriptions
	 *
	 * @return array<string,mixed> variable name => "(type) Description", along with the keys when nested
	 */
	public function compose_definitions( array $descriptions ): array {
		return array_map(
			fn( Variable_Description $description ) => $this->compose_definition( $description ),
			$descriptions
		);
	}

	/**
	 * @return string|array<string,mixed>
	 */
	protected function compose_definition( Variable_Description $description ) {
		$definition = sprintf( '(%s) %s', $description->type, $description->description );

		if ( is_array( $description->nested ) ) {
			return array(
				'definition' => $definition,
				'keys'       => $this->compose_definitions( $description->nested ),
			);
		}

		return $definition;
	}
}
