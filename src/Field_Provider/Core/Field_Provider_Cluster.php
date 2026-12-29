<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core;

defined( 'ABSPATH' ) || exit;

use DateTime;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Field_Provider_Integration;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;

abstract class Field_Provider_Cluster extends Loggable_Actor implements Actor {
	/**
	 * 1. must be more than the default 10, so it's executed after the data vendor plugins fully loaded themselves (e.g. MetaBox has loading inside this hook)
	 * 2. '15' gives the ability to shift back when it needs, while still been after the default one.
	 */
	const PLUGINS_LOADED_HOOK_PRIORITY = 15;


	/**
	 * @var array<string, Field_Provider> name => instance
	 */
	private array $provider_cluster;
	/**
	 * Vendor => field_id => Field_Meta.
	 *
	 * @var array<string, array<string, Field_Meta>>
	 */
	private array $field_meta_cache;
	/**
	 * Vendor => field_type => Markup_Field.
	 *
	 * @var array<string, array<string, Markup_Field|null>>
	 */
	private array $markup_field_cache;
	private Instance_Container $container;
	/**
	 * @var class-string<Field_Provider>[]
	 */
	private array $provider_classes;

	/**
	 * @param class-string<Field_Provider>[] $provider_classes
	 */
	public function __construct( Logger $logger, Instance_Container $container, array $provider_classes ) {
		parent::__construct( $logger );

		$this->container          = $container;
		$this->provider_classes   = $provider_classes;
		$this->provider_cluster   = array();
		$this->field_meta_cache   = array();
		$this->markup_field_cache = array();
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// 1. with the higher priority than the default one, to make sure all vendor codes are loaded.
		// 2. still small, to be earlier than the rest of AVF code listening to this hook
		self::add_action(
			'plugins_loaded',
			array( $this, 'load_available_vendors' ),
			self::PLUGINS_LOADED_HOOK_PRIORITY
		);

		$this->make_integration_instances( $route_detector );
	}

	/**
	 * @return string[]
	 */
	public static function get_all_conditional_fields(): array {
		return array(
			Field_Settings::FIELD_LINK_LABEL,
			Field_Settings::FIELD_IS_LINK_TARGET_BLANK,
			Field_Settings::FIELD_ACF_VIEW_ID,
			Field_Settings::FIELD_SLIDER_TYPE,
			Field_Settings::FIELD_MAP_MARKER_ICON,
			Field_Settings::FIELD_MAP_MARKER_ICON_TITLE,
			Field_Settings::FIELD_MAP_ADDRESS_FORMAT,
			Field_Settings::FIELD_IS_MAP_WITH_ADDRESS,
			Field_Settings::FIELD_IS_MAP_WITHOUT_GOOGLE_MAP,
			Field_Settings::FIELD_IMAGE_SIZE,
			Field_Settings::FIELD_LIGHTBOX_TYPE,
			Field_Settings::FIELD_GALLERY_WITH_LIGHT_BOX,
			Field_Settings::FIELD_GALLERY_TYPE,
			Field_Settings::FIELD_OPTIONS_DELIMITER,
			Field_Settings::FIELD_TAXONOMY,
		);
	}

	/**
	 * @return  array<string, Field_Provider> name => instance
	 */
	public function get_provider_cluster(): array {
		return $this->provider_cluster;
	}

	public function get_markup_field_instance(
		string $vendor_name,
		string $field_type
	): ?Markup_Field {
		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->get_cached_markup_field( $vendor_name, $field_type );
		}

		return null;
	}

	public function is_empty_value_supported_in_markup( string $vendor_name, string $field_type ): bool {
		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor_name ]->is_empty_value_supported_in_markup( $field_type );
		}

		return false;
	}

	/**
	 * @param string $vendor_name
	 *
	 * @return string[]
	 */
	public function get_supported_field_types( string $vendor_name ): array {
		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor_name ]->get_supported_field_types();
		}

		return array();
	}

	public function get_field_meta( string $vendor_name, string $field_id ): Field_Meta {
		$vendor_cache = $this->field_meta_cache[ $vendor_name ] ?? array();

		if ( key_exists( $field_id, $vendor_cache ) ) {
			return $vendor_cache[ $field_id ];
		}

		$field_meta = $this->create_field_meta( $vendor_name, $field_id );

		$this->field_meta_cache[ $vendor_name ][ $field_id ] = $field_meta;

		return $field_meta;
	}

	/**
	 * @param array<string|int,mixed> $local_data
	 *
	 * @return mixed
	 */
	public function get_field_value(
		Field_Settings $field_settings,
		Field_Meta $field_meta,
		Item_Source $source,
		?Item_Settings $item_settings = null,
		bool $is_formatted = false,
		?array $local_data = null
	) {
		$vendor_name = $field_meta->get_vendor_name();

		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor_name ]->get_field_value(
				$field_settings,
				$field_meta,
				$source,
				$item_settings,
				$is_formatted,
				$local_data
			);
		}

		return null;
	}

	// use $isForceLoading for tests only.
	public function load_available_vendors( bool $is_force_loading = false ): void {
		$providers = $this->resolve_providers();

		foreach ( $providers as $vendor ) {
			$is_loaded = $is_force_loading || $vendor->is_available();

			if ( $is_loaded ) {
				$vendor_name = $vendor->get_name();

				$this->provider_cluster[ $vendor_name ] = $vendor;
			}
		}
	}

	/**
	 * @return string[]
	 */
	public function get_field_front_assets( string $vendor_name, Field_Settings $field_settings ): array {
		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			$field_front_assets = $this->provider_cluster[ $vendor_name ]->get_field_front_assets( $field_settings );

			// avoid duplicates (can be in case of the inheritance chain).
			return array_unique( $field_front_assets );
		}

		return array();
	}

	/**
	 * @return array{0:Field_Settings[],1:Field_Settings[]}
	 */
	public function get_fields_with_pattern( string $asset_name, Layout_Settings $layout_settings ): array {
		$fields = array(
			array(),
			array(),
		);

		foreach ( $layout_settings->items as $item ) {
			foreach ( $item->repeater_fields as $repeater_field ) {
				if ( $this->has_front_asset( $asset_name, $repeater_field ) ) {
					$fields[1][] = $repeater_field;
				}
			}

			if ( $this->has_front_asset( $asset_name, $item->field ) ) {
				$fields[0][] = $item->field;
			}
		}

		return $fields;
	}

	public function is_field_type_with_sub_fields( string $vendor, string $field_type ): bool {
		if ( key_exists( $vendor, $this->provider_cluster ) ) {
			$types_with_sub_fields = $this->provider_cluster[ $vendor ]->get_field_types_with_sub_fields();

			return in_array(
				$field_type,
				$types_with_sub_fields,
				true
			);
		}

		return false;
	}

	public function convert_date_to_string_for_db_comparison(
		string $vendor,
		DateTime $date_time,
		Field_Meta $field_meta
	): string {
		if ( key_exists( $vendor, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor ]->convert_date_to_string_for_db_comparison(
				$date_time,
				$field_meta
			);
		}

		return '';
	}

	public function get_vendor_name_by_key( string $key ): string {
		// for ACF and custom fields source isn't set.
		$separator_position = strpos( $key, ':' );

		if ( is_int( $separator_position ) ) {
			$key_parts = explode( ':', $key );

			return $key_parts[0];
		}

		$field_id = Field_Settings::get_field_id_by_key( $key );

		return $this->resolve_legacy_vendor_name( $field_id );
	}

	/**
	 * @return null|array{title:string,url:string}
	 */
	public function get_group_link_by_group_id( string $group_id, string $vendor_name = '' ): ?array {
		$is_vendor_given = strlen( $vendor_name ) > 0;

		$vendor_name = $is_vendor_given ?
			$vendor_name :
			$this->get_vendor_name_by_group_id( $group_id );
		$plain_group_id = $is_vendor_given ?
			$group_id :
			self::get_unprefixed_group_id( $group_id );

		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor_name ]->get_group_link_by_group_id( $plain_group_id );
		}

		return null;
	}

	public function convert_string_to_date_time( Field_Meta $field_meta, string $value ): ?DateTime {
		$vendor_name = $field_meta->get_vendor_name();

		if ( key_exists( $vendor_name, $this->provider_cluster ) ) {
			return $this->provider_cluster[ $vendor_name ]->convert_string_to_date_time( $field_meta, $value );
		}

		return null;
	}

	/**
	 * @return string[] uniqueIds
	 */
	public function get_related_view_unique_ids( Layout_Settings $layout_settings ): array {
		$related_view_unique_ids      = array();
		$fields_with_active_view_link = $layout_settings->get_fields_with_view_link();

		foreach ( $fields_with_active_view_link as $field_data ) {
			$field_meta  = $field_data->get_field_meta();
			$vendor_name = $field_meta->get_vendor_name();
			$field_type  = $field_meta->get_type();

			$is_active_link = $this->is_field_with_active_view_link(
				$field_data,
				$vendor_name,
				$field_type
			);

			if ( $is_active_link ) {
				$related_view_unique_ids[] = $field_data->acf_view_id;
			}
		}

		// remove duplicates.
		$related_view_unique_ids = array_unique( $related_view_unique_ids );

		return array_values( $related_view_unique_ids );
	}

	/**
	 * @return Field_Provider[]
	 */
	protected function resolve_providers(): array {
		return array_map(
			fn( string $provider_class ): Field_Provider => $this->container->resolve( $provider_class ),
			$this->provider_classes
		);
	}

	protected function get_cached_markup_field( string $vendor_name, string $field_type ): ?Markup_Field {
		$vendor_cache = $this->markup_field_cache[ $vendor_name ] ?? array();

		if ( ! key_exists( $field_type, $vendor_cache ) ) {
			$vendor = $this->provider_cluster[ $vendor_name ];

			$this->markup_field_cache[ $vendor_name ][ $field_type ] = $vendor->get_markup_field_instance( $field_type );
		}

		return $this->markup_field_cache[ $vendor_name ][ $field_type ];
	}

	protected function get_vendor_name_by_group_id( string $group_id ): string {
		$fake_key = sprintf( '%s|fake-field-id', $group_id );

		return $this->get_vendor_name_by_key( $fake_key );
	}

	/**
	 * Back compatibility: keys without the vendor prefix.
	 */
	abstract protected function resolve_legacy_vendor_name( string $field_id ): string;

	protected function is_field_with_active_view_link(
		Field_Settings $field_settings,
		string $vendor_name,
		string $field_type
	): bool {
		$has_external_layout = $field_settings->has_external_layout();
		$markup_instance     = $this->get_markup_field_instance( $vendor_name, $field_type );

		$is_linkable = $has_external_layout && $markup_instance instanceof Markup_Field;

		/**
		 * The field must have the acfViewId in the conditional fields
		 * (as can leave from the previous field type, e.g. after clone).
		 */
		if ( $is_linkable ) {
			$field_meta         = $field_settings->get_field_meta();
			$conditional_fields = $markup_instance->get_settings_provider()->get_conditional_fields( $field_meta );

			return in_array(
				Field_Settings::FIELD_ACF_VIEW_ID,
				$conditional_fields,
				true
			);
		}

		return false;
	}

	protected function make_integration_instances( Route_Detector $route_detector ): void {
		// must be on or later 'plugins_loaded', when meta plugins are loaded.
		self::add_action(
			'plugins_loaded',
			fn() => $this->load_integration_instances( $route_detector ),
			self::PLUGINS_LOADED_HOOK_PRIORITY + 1
		);
	}

	protected function load_integration_instances( Route_Detector $route_detector ): void {
		$layouts_settings_storage = $this->container->resolve( Layout_Settings_Storage::class );

		foreach ( $this->provider_cluster as $vendor ) {
			$integration_instance = $vendor->make_integration_instance( $this->container );

			// integration instance is optional (e.g. Woo and WP don't have).
			if ( $integration_instance instanceof Field_Provider_Integration ) {
				self::load_integration_instance(
					$route_detector,
					$integration_instance,
					$layouts_settings_storage
				);
			}
		}
	}

	protected function create_field_meta( string $vendor_name, string $field_id ): Field_Meta {
		$vendor     = $this->provider_cluster[ $vendor_name ] ?? null;
		$field_meta = new Field_Meta( $vendor_name, $field_id );

		// it's okay if vendor isn't loaded (e.g. it's ACF field and ACF plugin is not present on the site)
		// so it'll have fieldMeta with isFieldExists() false.
		if ( $vendor instanceof Field_Provider ) {
			$vendor->fill_field_meta( $field_meta );
		}

		return $field_meta;
	}

	protected function has_front_asset( string $asset_name, Field_Settings $field_settings ): bool {
		$vendor_name  = $this->get_vendor_name_by_key( $field_settings->key );
		$front_assets = $this->get_field_front_assets( $vendor_name, $field_settings );

		return in_array(
			$asset_name,
			$front_assets,
			true
		);
	}

	protected static function get_unprefixed_group_id( string $group_id ): string {
		$group_id_parts = explode( ':', $group_id );

		return $group_id_parts[1] ?? $group_id;
	}

	protected static function load_integration_instance(
		Route_Detector $route_detector,
		Field_Provider_Integration $data_vendor_integration,
		Layout_Settings_Storage $layouts_settings_storage
	): void {
		// functions below only for the admin part.
		if ( $route_detector->is_admin_route() ) {
			self::add_admin_integration( $data_vendor_integration );
		}
	}

	protected static function add_admin_integration( Field_Provider_Integration $data_vendor_integration ): void {
		$data_vendor_integration->add_tab_to_meta_group();
		$data_vendor_integration->add_column_to_list_table();
		$data_vendor_integration->validate_related_views_on_group_change();
		$data_vendor_integration->maybe_create_view_for_group();
	}
}
