<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Assets\ACE_Mods;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use WP_Post;
use WP_REST_Request;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\any;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-type FieldsList array<int,array<string,mixed>>
 */
abstract class Cpt_Interactive_Fields extends Actor_Base implements Actor {
	const REST_REFRESH_ROUTE = '';

	protected Public_Cpt $public_cpt;
	protected Postbox_Printer $postbox;
	protected Instance_Factory $instance_factory;
	protected Template_Integration_Storage $template_integration_storage;
	protected Field_Provider_Cluster $provider_cluster;
	protected Settings_Storage $settings;
	protected Cpt_Settings_Storage $cpt_settings_storage;

	public function __construct(
		Public_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Instance_Factory $instance_factory,
		Template_Integration_Storage $template_integration_storage,
		Field_Provider_Cluster $provider_cluster,
		Settings_Storage $settings,
		Cpt_Settings_Storage $cpt_settings_storage
	) {
		$this->public_cpt                   = $public_cpt;
		$this->postbox                      = $postbox;
		$this->instance_factory             = $instance_factory;
		$this->template_integration_storage = $template_integration_storage;
		$this->provider_cluster             = $provider_cluster;
		$this->settings                     = $settings;
		$this->cpt_settings_storage         = $cpt_settings_storage;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	// by tests, json in post_meta in 13 times quicker than ordinary postMeta way (30ms per 10 objects vs 400ms).
	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
	}

	public function register_rest_routes(): void {
		register_rest_route(
			Plugin::REST_NAMESPACE,
			static::REST_REFRESH_ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => fn( WP_REST_Request $request ): array =>
				$this->process_refresh_request( $request->get_json_params() ),
				'permission_callback' => fn(): bool => Avf_User::can_manage(),
			)
		);
	}

	public function get_cpt(): Public_Cpt {
		return $this->public_cpt;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_page_js_data(): array {
		$screen = get_current_screen();
		global $post;

		$is_our_add_screen = null !== $screen &&
							'post' === $screen->base &&
							'add' === $screen->action &&
							$screen->post_type === $this->public_cpt->cpt_name();

		// if permalink structure isn't set (?id=x), then the first postbox request is required
		// (otherwise the post status will left 'auto-draft').
		$is_post_box_request_required = '' === get_option( 'permalink_structure' ) &&
										$is_our_add_screen;

		$is_published           = 'publish' === $post->post_status;
		$autocomplete_variables = $is_published ?
			$this->instance_factory->get_autocomplete_variables( $post->post_name ) :
			array();

		$engines_meta = array_map(
			fn ( Template_Integration $integration )=>array(
				'autocompleteFunctions' => $integration->get_autocomplete_functions(),
				'autocompleteFilters'   => $integration->get_autocomplete_filters(),
				'provocativeSymbolsMap' => $integration->get_provocative_symbols_map(),
			),
			$this->template_integration_storage->get_integrations()
		);

		return array(
			'autocompleteVariables'    => $autocomplete_variables,
			'textareaItemsToRefresh'   => $this->get_editor_fields(),
			'refreshRoute'             => static::REST_REFRESH_ROUTE,
			'ajaxUrl'                  => admin_url( 'admin-ajax.php' ),
			'refreshNonce'             => wp_create_nonce( 'wp_rest' ),
			'mods'                     => ACE_Mods::get_all(),
			'markupTextarea'           => $this->resolve_editor_data( $post ),
			'fieldSelect'              => $this->get_select_fields(),
			'joinedEditors'            => $this->compose_joined_editors(),
			'isWordpressComHosting'    => Plugin::is_wordpress_com_hosting(),
			'isPostboxRequestRequired' => $is_post_box_request_required,
			'allFieldChoicesInEnglish' => $this->get_all_field_choices_in_english(),
			'enginesMeta'              => $engines_meta,
			'lazyFields'               => $this->get_lazy_fields( $post ),
		);
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return array<string,mixed>
	 */
	protected function process_refresh_request( array $args ): array {
		$post_id = int( $args, '_postId' );

		$post = get_post( $post_id );

		if ( is_null( $post ) ||
			$post->post_type !== $this->public_cpt->cpt_name() ) {
			return array( 'error' => 'Post id is wrong' );
		}

		return $this->get_interactive_response( $post );
	}


	/**
	 * @return array<string,mixed>
	 */
	protected function get_interactive_response( WP_Post $post ): array {
		return array(
			'editorsData' => $this->resolve_editor_data( $post ),
		);
	}

	/**
	 * @return FieldsList
	 */
	protected function resolve_editor_data( WP_Post $post ): array {
		$editors_js_data = $this->get_editors_js_data();
		$theme_settings  = $this->resolve_theme_settings( $post );

		return $this->define_editor_mods( $editors_js_data, $theme_settings );
	}

	/**
	 * Ready HTML for the elements filled only when their ACF field becomes visible: selector => HTML.
	 *
	 * @return array<string,string>
	 */
	protected function get_lazy_fields( WP_Post $post ): array {
		return array();
	}

	/**
	 * @return FieldsList
	 */
	abstract protected function get_editors_js_data(): array;

	/**
	 * @return string[]
	 */
	abstract protected function get_editor_fields(): array;

	/**
	 * @return FieldsList
	 */
	abstract protected function get_select_fields(): array;

	/**
	 * Groups of fields shown as one editor, with a tab per field (the order is the tabs order)
	 *
	 * @return string[][]
	 */
	abstract protected function get_joined_editors(): array;

	/**
	 * @return array<string,string> field name => tab label
	 */
	abstract protected function get_editor_tab_labels(): array;

	/**
	 * @return array<int,array<int,array<string,string>>>
	 */
	protected function compose_joined_editors(): array {
		$tab_labels = $this->get_editor_tab_labels();

		return array_map(
			fn( array $field_names )=>array_map(
				fn( string $field_name )=>array(
					'selector' => self::resolve_selector( $field_name ),
					'label'    => $tab_labels[ $field_name ] ?? $field_name,
				),
				$field_names
			),
			$this->get_joined_editors()
		);
	}

	protected static function resolve_selector( string $field_name ): string {
		return sprintf( '.acf-field[data-name="%s"]', $field_name );
	}

	protected function resolve_theme_settings( WP_Post $post ): Cpt_Theme_Settings {
		$cpt_settings = 'publish' === $post->post_status ?
			$this->cpt_settings_storage->get( $post->post_name ) :
			null;

		return $cpt_settings instanceof Cpt_Theme_Settings ?
			$cpt_settings :
			$this->settings;
	}

	/**
	 * @param FieldsList $textareas
	 *
	 * @return FieldsList
	 */
	protected function define_editor_mods( array $textareas, Cpt_Theme_Settings $theme_settings ): array {
		foreach ( $textareas as &$field ) {
			$mode = any( $field, 'mode' );

			if ( is_string( $mode ) ) {
				continue;
			}

			$field_id   = string( $field, 'idSelector' );
			$field_name = Group::resolve_field_name_from_id( $field_id );

			$template_engine   = $this->instance_factory->resolve_template_field_engine( $field_name, $theme_settings );
			$field_integration = $this->template_integration_storage->resolve_integration( $template_engine );

			$field['engine'] = $template_engine;
			$field['mode']   = $field_integration instanceof Template_Integration ?
				$field_integration->get_ace_mode() :
				'_unknown';
		}

		return $textareas;
	}

	/**
	 * For field is generation. Unlike the select option labels it:
	 * a) Uses field name as a source, not a label.
	 * b) Converts non-english strings, like 'як справи' to 'jak spravi' (if available).
	 *
	 * The 'b' part is useful only for ACF, as MetaBox and Pods don't allow non-English field names.
	 *
	 * @return array<string, string>
	 */
	protected function get_all_field_choices_in_english(): array {
		// with flag to use field names instead of labels, it's more logical,
		// especially for ML websites, which may have non-English labels, while English names.
		/**
		 * @var array<string, string> $field_choices
		 */
		$field_choices = array_merge(
			$this->provider_cluster->get_field_choices(
				false,
				false,
				true
			),
			$this->provider_cluster->get_sub_field_choices( false, true )
		);

		// optionally: convert all non-English pieces in names to English:
		// this function is part of the Intl extension, and can be missing in some environments.
		if ( ! function_exists( 'transliterator_transliterate' ) ) {
			return $field_choices;
		}

		foreach ( $field_choices as &$value ) {
			// converts non-english strings, like 'як справи' to 'jak spravi'.
			$transliterated = transliterator_transliterate( 'Any-Latin; Latin-ASCII;', $value );
			$value          = string( $transliterated );
		}

		return $field_choices;
	}
}
