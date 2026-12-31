<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\Variable;

defined( 'ABSPATH' ) || exit;

/**
 * Composes what is derived from the variable descriptions: their definitions and fake values.
 */
final class Variable_Definition_Composer {
	// non-empty and numeric, so conditions pass and math doesn't fail.
	const DEFAULT_VALUES = array(
		'string' => '1',
		'int'    => 1,
		'bool'   => true,
	);

	/**
	 * @param array<string,Variable_Description> $descriptions
	 *
	 * @return array<string,mixed> variable name => "(type) Description", along with the keys when nested
	 */
	public function compose_definitions( array $descriptions ): array {
		$actual_descriptions = array_filter(
			$descriptions,
			fn( Variable_Description $description ) => ! $description->is_deprecated
		);

		return array_map(
			fn( Variable_Description $description ) => $this->compose_definition( $description ),
			$actual_descriptions
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function compose_variables( Variable_Description $description ): array {
		return array_map(
			fn( Variable_Description $nested ) => $this->compose_value( $nested ),
			$description->nested ?? array()
		);
	}

	/**
	 * @return string|array<string,mixed>
	 */
	protected function compose_definition( Variable_Description $description ) {
		$definition = sprintf( '(%s) %s', $description->type, $description->description );

		if ( is_array( $description->nested ) ) {
			return $this->compose_object_definition(
				$definition,
				$description->nested,
				$description->provider
			);
		}

		return $definition;
	}

	/**
	 * @param array<string,Variable_Description> $nested
	 *
	 * @return array<string,mixed>
	 */
	protected function compose_object_definition( string $definition, array $nested, string $provider ): array {
		$provider_entry = self::get_provider_entry( $provider );
		$keys           = $this->compose_definitions( $nested );

		return array_merge(
			array( 'definition' => $definition ),
			$provider_entry,
			array( 'keys' => $keys )
		);
	}

	/**
	 * @return mixed
	 */
	protected function compose_value( Variable_Description $description ) {
		if ( null !== $description->example ) {
			return $description->example;
		}

		if ( key_exists( $description->type, self::DEFAULT_VALUES ) ) {
			return self::DEFAULT_VALUES[ $description->type ];
		}

		return $this->compose_nested_value( $description );
	}

	/**
	 * @return array<int|string,mixed>
	 */
	protected function compose_nested_value( Variable_Description $description ): array {
		$variables = $this->compose_variables( $description );
		$count     = count( $variables );

		$is_filled_list = 'list' === $description->type && $count > 0;

		// a list has a single item, to get its loop body validated.
		return $is_filled_list ?
			array( $variables ) :
			$variables;
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_provider_entry( string $provider ): array {
		$is_filled = strlen( $provider ) > 0;

		return $is_filled ?
			array( 'provider' => $provider ) :
			array();
	}
}
