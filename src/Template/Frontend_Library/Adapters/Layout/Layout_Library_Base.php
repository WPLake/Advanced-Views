<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Frontend_Library\Adapters\Layout;

use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Frontend_Library_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Markup\Layout_Selector_Builder;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Style\Provider\Style_Provider;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Style\Pattern\Style_Pattern;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Script\Builder\Script_Pattern_Builder;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Style\Builder\Style_Builder;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Script\Provider\Script_Provider;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Script\Pattern\Script_Pattern;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

defined( 'ABSPATH' ) || exit;

abstract class Layout_Library_Base implements Layout_Library {
	const NAME = '';

	private Field_Provider_Cluster $provider_cluster;
	private string $auto_discover_name;
	protected Script_Pattern_Builder $script_pattern_builder;
	protected Style_Builder $style_builder;

	public function __construct( Field_Provider_Cluster $provider_cluster, Script_Pattern_Builder $script_pattern_builder, Style_Builder $style_builder ) {
		$this->provider_cluster       = $provider_cluster;
		$this->script_pattern_builder = $script_pattern_builder;
		$this->style_builder          = $style_builder;
		$this->auto_discover_name     = '';
	}

	public function get_name(): string {
		return static::NAME;
	}

	public function get_auto_discover_name(): string {
		return $this->auto_discover_name;
	}

	public static function get_meta(): Frontend_Library_Meta {
		return ( new Frontend_Library_Meta() )
			->set_version( '1.0.0' )
			->set_short_description( __( 'plugin-provided', 'acf-views' ) );
	}

	public function get_js_library(): ?Script_Provider {
		return null;
	}

	public function get_css_library(): ?Style_Provider {
		return null;
	}

	public function reset_library(): void {
		$script_provider = $this->get_js_library();
		$style_provider  = $this->get_css_library();

		if ( $script_provider instanceof Script_Provider ) {
			$script_provider->reset_scripts();
		}

		if ( $style_provider instanceof Style_Provider ) {
			$style_provider->reset_styles();
		}
	}

	protected function set_auto_discover_name( string $auto_discover_name ): void {
		$this->auto_discover_name = $auto_discover_name;
	}

	public function get_template_pattern( Field_Settings $field_settings, Layout_Settings $layout_settings ): ?string {
		return null;
	}

	/**
	 * The CSS declaration of the field, or null when the pattern has no CSS code for it.
	 *
	 * @return class-string<Style_Pattern>|null
	 */
	protected function resolve_css_pattern( Field_Settings $field_settings, Layout_Settings $layout_settings ): ?string {
		return null;
	}

	/**
	 * The JS declaration of the field, or null when the pattern has no JS code for it.
	 *
	 * @return class-string<Script_Pattern>|null
	 */
	protected function resolve_js_pattern( Field_Settings $field_settings, Layout_Settings $layout_settings ): ?string {
		return null;
	}

	/**
	 * The field's JS code with its wrapper, or an empty string when the pattern has no JS code for it.
	 */
	protected function create_js_snippet(
		string $var_name,
		Field_Settings $field_settings,
		Layout_Settings $layout_settings,
		string $js_field_selector,
		bool $is_multiple
	): string {
		$js_pattern = $this->resolve_js_pattern( $field_settings, $layout_settings );

		if ( is_string( $js_pattern ) ) {
			if ( $is_multiple ) {
				return $this->script_pattern_builder->build_multiple_items( $js_pattern, $js_field_selector );
			}

			return $this->script_pattern_builder->build_single_item( $js_pattern, $var_name, $js_field_selector );
		}

		return '';
	}

	protected function get_item_selector(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		bool $is_full,
		bool $is_with_magic_selector,
		string $target = 'field'
	): string {
		$template_pattern = $this->get_template_pattern( $field_settings, $layout_settings );

		if ( is_string( $template_pattern ) &&
			$template_pattern::get_wrapper() instanceof Html_Tag ) {
			$target = '';
		}

		$item_selector = Layout_Selector_Builder::get_field_selector( $layout_settings, $field_settings, $target );

		if ( $is_full ) {
			$selector_parts = array(
				Layout_Selector_Builder::get_view_selector( $layout_settings ),
				$item_selector,
			);
			$item_selector  = join( ' ', $selector_parts );
		}

		// short version isn't available when common classes are used
		// e.g. ".acf-view__name .acf-view__field" required full.
		if ( ! $is_full &&
			! $layout_settings->is_with_common_classes ) {
			$selector_parts = explode( ' ', $item_selector );
			$last_index     = count( $selector_parts ) - 1;
			$item_selector  = $selector_parts[ $last_index ];
		}

		if ( $is_with_magic_selector ) {
			$bem_name      = $layout_settings->get_bem_name();
			$bem_prefix    = sprintf( '.%s__', $bem_name );
			$prefix_length = strlen( $bem_prefix );
			$item_tail     = substr( $item_selector, $prefix_length );
			$item_selector = sprintf( '#%s__%s', Layout_Settings::MAGIC_CSS_SELECTOR, $item_tail );
		}

		return $item_selector;
	}

	/**
	 * @return array<string,string>
	 */
	public function generate_layout_css( Layout_Settings $layout_settings ): array {
		$css_pieces = array();
		$fields     = $this->get_target_fields( $layout_settings );

		foreach ( $fields as $field ) {
			$field_selector = $this->get_item_selector( $layout_settings, $field, false, true );
			$var_name       = $field->get_template_field_id();
			$css_pattern    = $this->resolve_css_pattern( $field, $layout_settings );

			if ( is_string( $css_pattern ) ) {
				$css_pieces[ $var_name ] = $this->style_builder->build( $css_pattern::get_css_rules(), $field_selector );
			}
		}

		return $css_pieces;
	}

	/**
	 * @return array<string,string>
	 */
	public function generate_layout_js( Layout_Settings $layout_settings ): array {
		[$target_fields, $target_sub_fields] = $this->provider_cluster->get_fields_with_pattern(
			static::NAME,
			$layout_settings
		);

		$field_pieces     = $this->create_js_snippets( $layout_settings, $target_fields, $layout_settings->is_multiple() );
		$sub_field_pieces = $this->create_js_snippets( $layout_settings, $target_sub_fields, true );

		return array_merge( $field_pieces, $sub_field_pieces );
	}

	/**
	 * @return Field_Settings[]
	 */
	protected function get_target_fields( Layout_Settings $layout_settings ): array {
		[$target_fields, $target_sub_fields] = $this->provider_cluster->get_fields_with_pattern(
			static::NAME,
			$layout_settings
		);

		return array_merge( $target_fields, $target_sub_fields );
	}

	/**
	 * @param Field_Settings[] $fields
	 *
	 * @return array<string,string>
	 */
	protected function create_js_snippets( Layout_Settings $layout_settings, array $fields, bool $is_multiple ): array {
		$js_snippets = array();

		foreach ( $fields as $field ) {
			$field_selector = $this->get_item_selector( $layout_settings, $field, false, false );
			$var_name       = $field->get_template_field_id();
			$js_snippet     = $this->create_js_snippet(
				$var_name,
				$field,
				$layout_settings,
				$field_selector,
				$is_multiple
			);

			if ( '' !== $js_snippet ) {
				$js_snippets[ $var_name ] = $js_snippet;
			}
		}

		return $js_snippets;
	}
}
