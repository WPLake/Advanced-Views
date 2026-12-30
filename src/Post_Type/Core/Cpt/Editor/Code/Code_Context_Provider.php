<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Assets\ACE_Mods;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use WP_Post;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Engine\Editor_Mode_Resolver;

/**
 * @phpstan-type FieldsList array<int,array<string,mixed>>
 */
final class Code_Context_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Editor_Mode_Resolver $mode_resolver;
	protected Code_Editor_Config $config;

	public function __construct( Editor_Mode_Resolver $mode_resolver, Code_Editor_Config $config ) {
		$this->mode_resolver = $mode_resolver;
		$this->config        = $config;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'markupTextarea' => $this->resolve_editor_data( $post ),
			'mods'           => ACE_Mods::get_all(),
			'joinedEditors'  => $this->compose_joined_editors(),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		return array(
			'editorsData' => $this->resolve_editor_data( $post ),
		);
	}

	/**
	 * @return FieldsList
	 */
	protected function resolve_editor_data( WP_Post $post ): array {
		$editors = $this->config->get_editors_js_data();

		return $this->mode_resolver->define_editor_modes( $editors, $post );
	}

	/**
	 * @return array<int,array<int,array<string,string>>>
	 */
	protected function compose_joined_editors(): array {
		$tab_labels     = $this->config->get_editor_tab_labels();
		$joined_editors = $this->config->get_joined_editors();

		return array_map(
			fn( array $field_names ) => self::compose_joined_editor( $field_names, $tab_labels ),
			$joined_editors
		);
	}

	/**
	 * @param string[] $field_names
	 * @param array<string,string> $tab_labels
	 *
	 * @return array<int,array<string,string>>
	 */
	protected static function compose_joined_editor( array $field_names, array $tab_labels ): array {
		$compose_tab = fn( string $field_name ) => array(
			'selector' => Element_Selector::resolve_field_selector( $field_name ),
			'label'    => $tab_labels[ $field_name ] ?? $field_name,
		);

		return array_map( $compose_tab, $field_names );
	}
}
