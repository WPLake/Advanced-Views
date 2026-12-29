<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods;

defined( 'ABSPATH' ) || exit;

use DateTime;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Vendor\Field_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Field_Provider_Integration;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker\Date_Picker_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Html\Html_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Plain\Plain_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object\Post_Object_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select\Select_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False\True_False_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Url\Url_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Pick\Pods_Pick_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload\Pods_Upload_Field;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Pods_Migrate_Packages;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arrayOrNull;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\boolExtended;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

class Pods_Data_Vendor extends Field_Provider_Base {
	const NAME = 'pods';

	/**
	 * @var array<string|int,mixed>|null
	 */
	private ?array $pick_related_objects;

	public function __construct( Logger $logger ) {
		parent::__construct( $logger );

		$this->pick_related_objects = null;
	}

	// groupId without the type doesn't allow to identify the group itself.
	public static function get_pods_group_id( string $pod_name, string $group_id ): string {
		$parts = array(
			$pod_name,
			$group_id,
		);

		return join( '.', $parts );
	}

	// fieldId without the type doesn't allow to identify the field itself.
	public static function get_pods_field_id( string $type, string $field_id ): string {
		$parts = array(
			$type,
			$field_id,
		);

		return join( '.', $parts );
	}

	public function get_name(): string {
		return static::NAME;
	}

	public function get_label(): string {
		return __( 'Pods', 'acf-views' );
	}

	public function is_meta_vendor(): bool {
		return true;
	}

	public function is_available(): bool {
		return function_exists( 'pods' );
	}

	public function make_integration_instance( Instance_Container $container ): ?Field_Provider_Integration {
		return new Pods_Integration(
			$container->resolve( Item_Settings::class ),
			$container->resolve( Layout_Settings_Storage::class ),
			$container->resolve( Field_Provider_Cluster::class ),
			$container->resolve( Layout_Save_Actions::class ),
			$container->resolve( Layout_Factory::class ),
			$container->resolve( Layout_Renderer::class ),
			$this,
			$container->resolve( Layout_Shortcode_Renderer::class ),
			$container->resolve( Settings_Storage::class ),
			$container->resolve( Layout_Cpt::class ),
			$container->resolve( Html_Renderer::class )
		);
	}

	public function get_field_types(): array {
		$text = array(
			'text'     => new Plain_Field(),
			'website'  => new Url_Field(),
			'phone'    => new Plain_Field(),
			'email'    => new Plain_Field(),
			'password' => new Plain_Field(),
		);

		$paragraph = array(
			'paragraph' => new Html_Field( true, true ),
			'wysiwyg'   => new Html_Field( true, true ),
			'code'      => new Html_Field(),
		);

		$date = array(
			'datetime' => new Date_Picker_Field(),
			'date'     => new Date_Picker_Field(),
			'time'     => new Date_Picker_Field(),
		);

		$number = array(
			'number'   => new Plain_Field(),
			'currency' => new Html_Field(),
		);

		$relationship = array(
			'file'   => new Pods_Upload_Field(
				new Image_Field(),
				new File_Field( new Link_Field() ),
				new Gallery_Field( new Image_Field() )
			),
			'oembed' => new Html_Field(),
			'pick'   => new Pods_Pick_Field(
				new Select_Field(),
				new User_Field( new Link_Field() ),
				new Post_Object_Field( new Link_Field() ),
				new Taxonomy_Field( new Link_Field() ),
				new File_Field( new Link_Field() )
			),
		);

		$other = array(
			'boolean' => new True_False_Field(),
			'color'   => new Plain_Field(),
		);

		return array_merge( $text, $paragraph, $date, $number, $relationship, $other );
	}

	/**
	 * @return array<string, string>
	 */
	public function get_group_choices(): array {
		$group_choices = array();
		$groups_by_pod = self::get_groups();

		foreach ( $groups_by_pod as $type => $groups ) {
			foreach ( $groups as $group ) {
				if ( false === method_exists( $group, 'get_args' ) ) {
					continue;
				}

				$group_info = self::get_object_args( $group );

				$group_id    = string( $group_info, 'name' );
				$group_title = string( $group_info, 'label' );

				$pods_group_id = self::get_pods_group_id( $type, $group_id );
				$group_key     = $this->get_group_key( $pods_group_id );

				$group_choices[ $group_key ] = sprintf( '[%s] %s', $type, $group_title );
			}
		}

		return $group_choices;
	}

	/**
	 * @param string[] $include_only_types
	 *
	 * @return array<string, Field_Meta>
	 */
	public function get_field_choices( array $include_only_types = array() ): array {
		$field_choices = array();
		$groups_by_pod = self::get_groups();

		foreach ( $groups_by_pod as $type => $groups ) {
			foreach ( $groups as $group ) {
				$group_choices = $this->get_group_field_choices( $group, $type, $include_only_types );
				$field_choices = array_merge( $field_choices, $group_choices );
			}
		}

		return $field_choices;
	}

	/**
	 * @param mixed[] $data
	 */
	public function fill_field_meta( Field_Meta $field_meta, array $data = array() ): void {
		$is_data_missing = 0 === count( $data );

		if ( $is_data_missing ) {
			$data = $this->find_field_info( $field_meta->get_field_id() );
		}

		$field_type = string( $data, 'type' );

		if ( ! $this->is_supported_data( $data ) ) {
			return;
		}

		$name           = string( $data, 'name' );
		$label          = string( $data, 'label' );
		$display_format = self::get_display_format( $data );
		$choices        = $this->get_choices( $data );
		$is_repeatable  = boolExtended( $data, 'repeatable' );
		$pro_stub_types = $this->get_pro_stub_field_types();
		$registered     = $this->get_registered_field_types();
		$return_format  = self::get_return_format( $data );
		$format_type    = self::get_format_type( $data );

		$is_pro_stub                 = in_array(
			$field_type,
			$pro_stub_types,
			true
		);
		$is_repeatable_not_supported = $is_repeatable && ! key_exists( 'group', $registered );

		$field_meta
			->set_is_native_type( true )
			->set_name( $name )
			->set_type( $field_type )
			->set_label( $label )
			->set_identifier( $name )
			->set_display_format( $display_format )
			->set_return_format( $return_format )
			->set_is_multiple( 'multi' === $format_type )
			->set_choices( $choices )
			->set_is_field_exist( true )
			->set_is_pro_only( $is_pro_stub || $is_repeatable_not_supported );

		if ( $is_repeatable ) {
			$field_meta
				->set_self_repeatable_meta( clone $field_meta )
				->set_type( 'group' );
		}
	}

	/**
	 * @param array<string|int,mixed>|null $local_data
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
		if ( function_exists( 'pods' ) ) {
			return $this->read_field_value( $field_meta, $source, $is_formatted, $local_data );
		}

		return null;
	}

	public function convert_string_to_date_time( Field_Meta $field_meta, string $value ): ?DateTime {
		$formats = self::get_date_formats();
		$type    = $field_meta->get_type();

		if ( key_exists( $type, $formats ) ) {
			$date_time = DateTime::createFromFormat( $formats[ $type ], $value );

			return $date_time instanceof DateTime ?
				$date_time :
				null;
		}

		return null;
	}

	public function convert_date_to_string_for_db_comparison(
		DateTime $date_time,
		Field_Meta $field_meta
	): string {
		$formats = self::get_date_formats();
		$type    = $field_meta->get_type();

		if ( key_exists( $type, $formats ) ) {
			return $date_time->format( $formats[ $type ] );
		}

		return '';
	}

	/**
	 * @return null|array{title:string,url:string}
	 */
	public function get_group_link_by_group_id( string $group_id ): ?array {
		$pod   = self::get_pod_object_by_group_id( $group_id );
		$group = self::get_group_object_by_group_id( $group_id );

		$is_valid = is_object( $pod ) &&
					is_object( $group ) &&
					method_exists( $pod, 'get_args' ) &&
					method_exists( $group, 'get_args' );

		if ( $is_valid ) {
			$pod_info   = self::get_object_args( $pod );
			$group_info = self::get_object_args( $group );

			$pod_id      = int( $pod_info, 'id' );
			$group_label = string( $group_info, 'label' );
			$edit_path   = sprintf( 'admin.php?page=pods&action=edit&id=%d', $pod_id );

			return array(
				'title' => $group_label,
				'url'   => admin_url( $edit_path ),
			);
		}

		return null;
	}

	/**
	 * @return array<string, Field_Meta>
	 */
	public function get_sub_field_choices(): array {
		return array();
	}

	/**
	 * Exports of the whole pod
	 * (as the group is dependent part, and won't be exported if the pod is missing)
	 *
	 * @return mixed[]|null
	 */
	public function get_group_export_data( string $group_id ): ?array {
		$pod = self::get_pod_object_by_group_id( $group_id );

		$is_supported = is_object( $pod ) &&
						is_callable( array( $pod, 'get_id' ) ) &&
						defined( 'PODS_DIR' ) &&
						class_exists( 'Pods_Migrate_Packages' ) &&
						is_callable( array( 'Pods_Migrate_Packages', 'export' ) );

		if ( $is_supported ) {
			$pod_id = $pod->get_id();

			return $this->get_pod_export( $pod_id, $group_id );
		}

		return null;
	}

	/**
	 * @param mixed[] $groups_data
	 *
	 * @return array<string, mixed>
	 */
	public function get_export_meta_data( array $groups_data ): array {
		$pods_version = defined( 'PODS_VERSION' ) ?
			constant( 'PODS_VERSION' ) :
			'';

		return array(
			'version' => $pods_version,
			'build'   => time(),
		);
	}

	/**
	 * @param mixed[] $group_data
	 * @param mixed[] $meta_data
	 */
	public function import_group( array $group_data, array $meta_data ): ?string {
		$is_supported = class_exists( 'Pods_Migrate_Packages' ) &&
						defined( 'PODS_DIR' ) &&
						is_callable( array( 'Pods_Migrate_Packages', 'import_pod' ) );

		if ( $is_supported ) {
			return $this->import_pod( $group_data, $meta_data );
		}

		return null;
	}

	/**
	 * @param mixed $pod_id
	 *
	 * @return mixed[]|null
	 */
	protected function get_pod_export( $pod_id, string $group_id ): ?array {
		$logger      = $this->get_logger();
		$log_context = array(
			'group_id' => $group_id,
		);

		include_once self::get_migrate_file();

		if ( ! class_exists( 'Pods_Migrate_Packages' ) ) {
			return null;
		}

		$export_args = array(
			'pods' => array( $pod_id ),
		);

		$export_data = Pods_Migrate_Packages::export( $export_args );

		if ( false === is_string( $export_data ) ) {
			$logger->warning( 'pods export failed', $log_context );

			return null;
		}

		$export_data = json_decode( $export_data, true );

		if ( false === is_array( $export_data ) ) {
			$logger->warning( 'pods export data is not an array', $log_context );

			return null;
		}

		$pods_export_data = arrayOrNull( $export_data, 'pods' );

		if ( null === $pods_export_data ) {
			$logger->warning( 'pods missing in the export data', $log_context );

			return null;
		}

		$is_filled = count( $pods_export_data ) > 0 && is_array( $pods_export_data[0] );

		return $is_filled ?
			$pods_export_data[0] :
			null;
	}

	/**
	 * @param mixed[] $group_data
	 * @param mixed[] $meta_data
	 */
	protected function import_pod( array $group_data, array $meta_data ): ?string {
		include_once self::get_migrate_file();

		if ( ! class_exists( 'Pods_Migrate_Packages' ) ) {
			return null;
		}

		$is_meta_missing = 0 === count( $meta_data );

		// for compatibility with our old export format, which didn't have meta.
		if ( $is_meta_missing ) {
			$meta_data = $this->get_export_meta_data( array() );
		}

		$import_args = array(
			'@meta' => $meta_data,
			'pods'  => array(
				$group_data,
			),
		);

		$imported_pod = Pods_Migrate_Packages::import( $import_args );

		if ( is_array( $imported_pod ) ) {
			return stringOrNull( $group_data, 'name' );
		}

		$logger      = $this->get_logger();
		$log_context = array(
			'group_data' => $group_data,
		);

		$logger->warning( 'Pods import failed', $log_context );

		return null;
	}

	/**
	 * @param mixed[] $data
	 */
	protected function is_supported_data( array $data ): bool {
		$field_type      = string( $data, 'type' );
		$supported_types = $this->get_supported_field_types();
		$is_filled       = count( $data ) > 0;
		$is_supported    = in_array(
			$field_type,
			$supported_types,
			true
		);

		return $is_filled && $is_supported;
	}

	/**
	 * @param array<string|int,mixed>|null $local_data
	 *
	 * @return mixed
	 */
	protected function read_field_value(
		Field_Meta $field_meta,
		Item_Source $source,
		bool $is_formatted,
		?array $local_data
	) {
		$field_id                           = $field_meta->get_field_id();
		[ $field_source_type, $field_name ] = self::split_pods_id( $field_id );
		$source_id                          = $source->get_meta_id();

		$value = $this->get_pods_value(
			$field_name,
			$field_source_type,
			$source_id,
			$is_formatted,
			$local_data
		);

		switch ( $field_meta->get_type() ) {
			case 'oembed':
				$value = self::get_oembed_html( $value );
				break;
		}

		return $value;
	}

	/**
	 * @param array<string,mixed> $data
	 */
	protected static function get_display_format( array $data ): string {
		$field_type = string( $data, 'type' );

		switch ( $field_type ) {
			case 'datetime':
				return self::get_datetime_display_format( $data );
			case 'date':
				return self::get_date_display_format( $data );
			case 'time':
				return self::get_time_display_format( $data );
		}

		return '';
	}

	/**
	 * @param array<string,mixed> $data
	 */
	protected static function get_datetime_display_format( array $data ): string {
		$date_time_type = string( $data, 'datetime_type' );

		if ( 'wp' === $date_time_type ) {
			$date_format = get_option( 'date_format' );
			$time_format = get_option( 'time_format' );

			$date_format = string( $date_format );
			$time_format = string( $time_format );

			return sprintf( '%s %s', $date_format, $time_format );
		}

		$display_format = string( $data, 'datetime_format' );
		$is_date_filled = strlen( $display_format ) > 0;
		$display_format = $is_date_filled ?
			self::get_php_date_format( $display_format ) :
			'';

		$date_time_type = string( $data, 'datetime_time_type' );

		$display_time_format = '24' === $date_time_type ?
			string( $data, 'datetime_time_format_24' ) :
			string( $data, 'datetime_time_format' );
		$is_time_filled      = strlen( $display_time_format ) > 0;
		$display_time_format = $is_time_filled ?
			self::get_php_time_format( $display_time_format ) :
			'';

		$is_time_filled = strlen( $display_time_format ) > 0;

		if ( $is_time_filled ) {
			$parts          = array(
				$display_format,
				$display_time_format,
			);
			$display_format = join( ' ', $parts );
		}

		return $display_format;
	}

	/**
	 * @param array<string,mixed> $data
	 */
	protected static function get_date_display_format( array $data ): string {
		$date_type = string( $data, 'date_type' );

		if ( 'wp' === $date_type ) {
			$format = get_option( 'date_format' );

			return string( $format );
		}

		$display_format = string( $data, 'date_format' );

		return self::get_php_date_format( $display_format );
	}

	/**
	 * @param array<string,mixed> $data
	 */
	protected static function get_time_display_format( array $data ): string {
		$time_type = string( $data, 'time_type' );

		if ( 'wp' === $time_type ) {
			$format = get_option( 'time_format' );

			return string( $format );
		}

		$display_time_format = '24' === $time_type ?
			string( $data, 'time_format_24' ) :
			string( $data, 'time_format' );

		return self::get_php_time_format( $display_time_format );
	}

	/**
	 * For file and pick fields.
	 *
	 * @param array<string,mixed> $data
	 */
	protected static function get_return_format( array $data ): string {
		$return_format = string( $data, 'file_type' );

		return '' === $return_format ?
			string( $data, 'pick_object' ) :
			$return_format;
	}

	/**
	 * For file and pick fields.
	 *
	 * @param array<string,mixed> $data
	 */
	protected static function get_format_type( array $data ): string {
		$format_type = string( $data, 'file_format_type' );

		return '' === $format_type ?
			string( $data, 'pick_format_type' ) :
			$format_type;
	}

	/**
	 * @return array{0:string,1:string}
	 */
	protected static function split_pods_id( string $field_id ): array {
		$id_parts = explode( '.', $field_id );

		return array( $id_parts[0], $id_parts[1] ?? '' );
	}

	/**
	 * @param mixed $value
	 */
	protected static function get_oembed_html( $value ): string {
		$is_filled = is_string( $value ) && strlen( $value ) > 0;
		$html      = $is_filled ?
			wp_oembed_get( $value ) :
			'';

		return is_string( $html ) ?
			$html :
			'';
	}

	/**
	 * @return array<string|int,mixed>
	 */
	protected function get_related_object( string $pick_object ): array {
		$pick_related_objects = $this->get_pick_related_objects();

		$is_related = key_exists( $pick_object, $pick_related_objects ) &&
						is_array( $pick_related_objects[ $pick_object ] );

		return $is_related ?
			$pick_related_objects[ $pick_object ] :
			array();
	}

	/**
	 * @return array<string|int,mixed>
	 */
	protected function get_pick_related_objects(): array {
		// cache.
		if ( is_array( $this->pick_related_objects ) ) {
			return $this->pick_related_objects;
		}

		$this->pick_related_objects = self::load_pick_related_objects();

		return $this->pick_related_objects;
	}

	/**
	 * @return mixed[]
	 */
	protected function get_dynamic_choices( string $pick_object ): array {
		$related_object = $this->get_related_object( $pick_object );

		$has_callback = key_exists( 'data_callback', $related_object ) &&
						is_callable( $related_object['data_callback'] );
		$options      = $has_callback ?
			call_user_func( $related_object['data_callback'] ) :
			array();

		return is_array( $options ) ?
			$options :
			array();
	}

	/**
	 * @param array<string,mixed> $data
	 *
	 * @return mixed[]
	 */
	protected function get_choices( array $data ): array {
		$pick_object = string( $data, 'pick_object' );

		if ( 'custom-simple' === $pick_object ) {
			$pick_choices = string( $data, 'pick_custom' );

			return self::parse_custom_choices( $pick_choices );
		}

		// skip non-select fields (in Fields/Pods_Pick_Field.php they don't employ the Select field).
		$non_select_objects = array( 'user', 'post_type', 'taxonomy', 'media' );

		$is_non_select = in_array(
			$pick_object,
			$non_select_objects,
			true
		);

		if ( $is_non_select ) {
			return array();
		}

		return $this->get_dynamic_choices( $pick_object );
	}

	/**
	 * @param int|string $source_id
	 * @param array<string|int,mixed>|null $local_data
	 *
	 * @return mixed
	 */
	protected function get_pods_value(
		string $field_name,
		string $field_source_type,
		$source_id,
		bool $is_formatted,
		?array $local_data = null
	) {
		if ( function_exists( 'pods' ) ) {
			if ( is_string( $source_id ) ) {
				$source_id = self::remove_source_prefix( $source_id );
			}

			// it also works with user/term/comment, as pod is attached to specific type (post/user/term).
			$pod = pods( $field_source_type, $source_id );

			$is_valid = is_object( $pod ) &&
						method_exists( $pod, 'is_valid' ) &&
						method_exists( $pod, 'field' ) &&
						$pod->is_valid();

			if ( $is_valid ) {
				return $pod->field( $field_name, null, $is_formatted );
			}
		}

		return null;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function find_field_info( string $field_id ): array {
		$id_parts          = explode( '.', $field_id );
		$field_source_type = $id_parts[0];
		$field_name        = $id_parts[1] ?? '';
		$groups_by_pod     = self::get_groups();
		$data              = array();

		foreach ( $groups_by_pod as $type => $groups ) {
			if ( $field_source_type !== $type ) {
				continue;
			}

			foreach ( $groups as $group ) {
				$field_info = self::find_group_field_info( $group, $field_name );

				if ( is_array( $field_info ) ) {
					$data = $field_info;
				}
			}
		}

		return $data;
	}

	/**
	 * @param string[] $include_only_types
	 *
	 * @return array<string, Field_Meta>
	 */
	protected function get_group_field_choices( object $group, string $type, array $include_only_types ): array {
		$field_choices = array();

		$is_group = method_exists( $group, 'get_args' ) && method_exists( $group, 'get_fields' );

		if ( ! $is_group ) {
			return $field_choices;
		}

		$group_info = self::get_object_args( $group );

		$group_name            = string( $group_info, 'name' );
		$group_id              = self::get_pods_group_id( $type, $group_name );
		$vendor_name           = $this->get_name();
		$supported_field_types = $this->get_supported_field_types();
		$fields                = $group->get_fields();

		foreach ( $fields as $field ) {
			$is_field = is_object( $field ) && method_exists( $field, 'get_args' );

			if ( ! $is_field ) {
				continue;
			}

			$field_info = self::get_object_args( $field );
			$field_type = string( $field_info, 'type' );

			$is_supported = in_array(
				$field_type,
				$supported_field_types,
				true
			);
			$is_included  = array() === $include_only_types || in_array(
				$field_type,
				$include_only_types,
				true
			);

			if ( ! $is_supported || ! $is_included ) {
				continue;
			}

			$field_name = string( $field_info, 'name' );
			$field_id   = self::get_pods_field_id( $type, $field_name );

			$field_key = $this->get_field_key( $group_id, $field_id );

			$field_meta = new Field_Meta( $vendor_name, $field_id );
			$this->fill_field_meta( $field_meta, $field_info );

			$field_choices[ $field_key ] = $field_meta;
		}

		return $field_choices;
	}

	/**
	 * @return array<string,array<int,object>>
	 */
	protected static function get_groups(): array {
		$pods_api = self::get_pods_api();

		if ( is_object( $pods_api ) && method_exists( $pods_api, 'load_pods' ) ) {
			$pods = $pods_api->load_pods();

			$groups = array();

			foreach ( $pods as $type => $pod ) {
				$is_pod = is_object( $pod ) && method_exists( $pod, 'get_groups' );

				if ( ! $is_pod ) {
					continue;
				}

				$type            = (string) $type;
				$pod_groups      = $pod->get_groups();
				$groups[ $type ] = array();

				foreach ( $pod_groups as $pod_group ) {
					$groups[ $type ][] = $pod_group;
				}
			}

			return $groups;
		}

		return array();
	}

	protected static function get_pod_object_by_group_id( string $group_id ): ?object {
		$pods_api = self::get_pods_api();

		if ( is_object( $pods_api ) && method_exists( $pods_api, 'load_pod' ) ) {
			$pod_id    = explode( '.', $group_id )[0];
			$load_args = array(
				'name' => $pod_id,
			);

			$pod = $pods_api->load_pod( $load_args );

			return is_object( $pod ) ?
				$pod :
				null;
		}

		return null;
	}

	protected static function get_group_object_by_group_id( string $group_id ): ?object {
		$pods_api = self::get_pods_api();

		if ( is_object( $pods_api ) && method_exists( $pods_api, 'load_group' ) ) {
			$pod_id         = explode( '.', $group_id )[0];
			$group_short_id = explode( '.', $group_id )[1] ?? '';
			$load_args      = array(
				'pod'  => $pod_id,
				'name' => $group_short_id,
			);

			$group = $pods_api->load_group( $load_args );

			return is_object( $group ) ?
				$group :
				null;
		}

		return null;
	}

	/**
	 * @return ?array<string,mixed>
	 */
	protected static function find_group_field_info( object $group, string $field_name ): ?array {
		if ( method_exists( $group, 'get_fields' ) ) {
			$fields = $group->get_fields();

			foreach ( $fields as $field ) {
				$is_field   = is_object( $field ) && method_exists( $field, 'get_args' );
				$field_info = $is_field ?
					self::get_object_args( $field ) :
					array();

				if ( $is_field && string( $field_info, 'name' ) === $field_name ) {
					return $field_info;
				}
			}
		}

		return null;
	}

	/**
	 * @return array<string,string>
	 */
	protected static function parse_custom_choices( string $pick_choices ): array {
		$choices   = array();
		$is_filled = strlen( $pick_choices ) > 0;
		$lines     = $is_filled ?
			explode( "\n", $pick_choices ) :
			array();

		foreach ( $lines as $line ) {
			$choice_parts = explode( '|', $line );
			$choice_key   = trim( $choice_parts[0] );
			// optional, can be just one value.
			$choice_value = key_exists( 1, $choice_parts ) ?
				trim( $choice_parts[1] ) :
				$choice_key;

			$choices[ $choice_key ] = $choice_value;
		}

		return $choices;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected static function get_object_args( object $pods_object ): array {
		$args = method_exists( $pods_object, 'get_args' ) ?
			$pods_object->get_args() :
			array();

		return is_array( $args ) ?
			$args :
			array();
	}

	protected static function get_migrate_file(): string {
		$pods_dir = constant( 'PODS_DIR' );

		return sprintf( '%scomponents/Migrate-Packages/Migrate-Packages.php', $pods_dir );
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_date_formats(): array {
		return array(
			'datetime' => 'Y-m-d H:i:s',
			'date'     => 'Y-m-d',
			'time'     => 'H:i:s',
		);
	}

	protected static function remove_source_prefix( string $source_id ): string {
		$prefixes = array( 'user_', 'term_', 'comment_' );

		foreach ( $prefixes as $prefix ) {
			$position = strpos( $source_id, $prefix );

			if ( is_int( $position ) ) {
				return str_replace( $prefix, '', $source_id );
			}
		}

		return $source_id;
	}

	protected static function get_pods_api(): ?object {
		$pods_api = function_exists( 'pods_api' ) ?
			pods_api() :
			null;

		return is_object( $pods_api ) ?
			$pods_api :
			null;
	}

	/**
	 * @return array<string|int,mixed>
	 */
	protected static function load_pick_related_objects(): array {
		$pods_pick = 'PodsField_Pick';

		$is_supported = class_exists( $pods_pick ) && property_exists( $pods_pick, 'related_objects' );

		if ( $is_supported ) {
			$pods_pick_instance = new $pods_pick();

			$is_usable = is_object( $pods_pick_instance ) && method_exists( $pods_pick_instance, 'setup_related_objects' );

			if ( $is_usable ) {
				call_user_func( array( $pods_pick_instance, 'setup_related_objects' ) );

				$related_objects = $pods_pick::$related_objects;

				return is_array( $related_objects ) ?
					$related_objects :
					array();
			}
		}

		return array();
	}

	protected static function get_php_date_format( string $js_date_format ): string {
		$date_formats = array(
			'mdy'       => 'm/d/Y',
			'mdy_dash'  => 'm-d-Y',
			'mdy_dot'   => 'm.d.Y',
			'dmy'       => 'd/m/Y',
			'dmy_dash'  => 'd-m-Y',
			'dmy_dot'   => 'd.m.Y',
			'ymd_slash' => 'Y/m/d',
			'ymd_dash'  => 'Y-m-d',
			'ymd_dot'   => 'Y.m.d',
			'dMy'       => 'd/M/Y',
			'dMy_dash'  => 'd-M-Y',
			'fjy'       => 'F j, Y',
			'fjsy'      => 'F jS, Y',
			'y'         => 'Y',
			'c'         => 'c',
		);

		return key_exists( $js_date_format, $date_formats ) ?
			$date_formats[ $js_date_format ] :
			'';
	}

	protected static function get_php_time_format( string $js_time_format ): string {
		$time_formats = array(
			'h_mm_A'     => 'g:i A',
			'h_mm_ss_A'  => 'g:i:s A',
			'hh_mm_A'    => 'h:i A',
			'hh_mm_ss_A' => 'h:i:s A',
			'h_mma'      => 'g:ia',
			'hh_mma'     => 'h:ia',
			'h_mm'       => 'g:i',
			'h_mm_ss'    => 'g:i:s',
			'hh_mm'      => 'h:i',
			'hh_mm_ss'   => 'h:i:s',
		);

		return key_exists( $js_time_format, $time_formats ) ?
			$time_formats[ $js_time_format ] :
			'';
	}
}
