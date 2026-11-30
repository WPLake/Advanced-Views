<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source;

defined( 'ABSPATH' ) || exit;

interface Source_Mapper_Provider {
	/**
	 * @return Source_Mapper|null Null if the item type is unknown.
	 */
	public function resolve_source_mapper( string $item_type ): ?Source_Mapper;
}
