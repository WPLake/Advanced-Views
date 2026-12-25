<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code;

defined( 'ABSPATH' ) || exit;


/**
 * The code editors of a CPT's edit screen.
 *
 * @phpstan-type FieldsList array<int,array<string,mixed>>
 */
interface Code_Editor_Config {
	/**
	 * @return FieldsList
	 */
	public function get_editors_js_data(): array;

	/**
	 * Groups of fields shown as one editor, with a tab per field (the order is the tabs order)
	 *
	 * @return string[][]
	 */
	public function get_joined_editors(): array;

	/**
	 * @return array<string,string> field name => tab label
	 */
	public function get_editor_tab_labels(): array;
}
