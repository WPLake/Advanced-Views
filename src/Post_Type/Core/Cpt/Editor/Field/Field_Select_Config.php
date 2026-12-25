<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;


/**
 * @phpstan-type FieldsList array<int,array<string,mixed>>
 */
interface Field_Select_Config {
	/**
	 * @return FieldsList
	 */
	public function get_select_fields(): array;
}
