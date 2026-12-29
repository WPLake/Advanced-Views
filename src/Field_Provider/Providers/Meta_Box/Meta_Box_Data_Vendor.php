<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use DateTime;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Vendor\Field_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Field_Provider_Integration;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Date_Picker\Date_Picker_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Html\Html_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\Plain\Plain_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object\Post_Object_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Vendor\Pro_Stub\Pro_Stub_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select\Select_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False\True_False_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Url\Url_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_File\Mb_File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Gallery\Mb_Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Image\Mb_Image_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Map\Mb_Map_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Taxonomy\Mb_Taxonomy_Field;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Block\Block_Item;
use WP_Post;
use RWMB_Field;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Field;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\boolExtended;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

class Meta_Box_Data_Vendor extends Field_Provider_Base {
	const NAME = 'meta-box';

	public function get_name(): string {
		return static::NAME;
	}

	public function get_label(): string {
		return __( 'Meta Box', 'acf-views' );
	}

	public function is_meta_vendor(): bool {
		return true;
	}

	public function is_available(): bool {
		return function_exists( 'rwmb_get_value' );
	}

	public function make_integration_instance( Instance_Container $container ): ?Field_Provider_Integration {
		return new Meta_Box_Integration(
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
		$basic = array(
			'checkbox'      => new True_False_Field(),
			'checkbox_list' => new Select_Field(),
			'radio'         => new Select_Field(),
			'select'        => new Select_Field(),
			'text'          => new Plain_Field(),
			'textarea'      => new Html_Field(),
		);

		$advanced = array(
			'autocomplete'    => new Select_Field(),
			// we need to use 'the_value' function, so HTML field fits here.
			'background'      => new Html_Field(),
			'button_group'    => new Select_Field(),
			'color'           => new Plain_Field(),
			'date'            => new Date_Picker_Field(),
			'datetime'        => new Date_Picker_Field(),
			'map'             => new Mb_Map_Field(),
			'hidden'          => new Plain_Field(),
			// FontAwesome or SVG icon.
			'icon'            => new Html_Field(),
			'image_select'    => new Select_Field(),
			'oembed'          => new Html_Field(),
			'osm'             => new Mb_Map_Field(),
			'password'        => new Plain_Field(),
			'select_advanced' => new Select_Field(),
			// it's a range number.
			'slider'          => new Plain_Field(),
			'switch'          => new True_False_Field(),
			'time'            => new Plain_Field(),
			'wysiwyg'         => new Html_Field(),
		);

		$html5 = array(
			'email'  => new Plain_Field(),
			'number' => new Plain_Field(),
			'range'  => new Plain_Field(),
			'url'    => new Url_Field(),
		);

		$wordpress = array(
			'post'              => new Post_Object_Field( new Link_Field() ),
			'sidebar'           => new Html_Field(),
			'taxonomy'          => new Mb_Taxonomy_Field( new Link_Field() ),
			'taxonomy_advanced' => new Mb_Taxonomy_Field( new Link_Field() ),
			'user'              => new User_Field( new Link_Field() ),
		);

		$upload = array(
			'file'           => new Mb_File_Field( new Link_Field() ),
			'file_advanced'  => new Mb_File_Field( new Link_Field() ),
			'file_input'     => new Mb_File_Field( new Link_Field() ),
			'file_upload'    => new Mb_File_Field( new Link_Field() ),
			'image'          => new Mb_Gallery_Field( new Mb_Image_Field( new Image_Field() ) ),
			'image_advanced' => new Mb_Gallery_Field( new Mb_Image_Field( new Image_Field() ) ),
			'image_upload'   => new Mb_Gallery_Field( new Mb_Image_Field( new Image_Field() ) ),
			'single_image'   => new Mb_Image_Field( new Image_Field() ),
			'video'          => new Html_Field(),
		);

		$layout = array(
			'group' => new Pro_Stub_Field(),
		);

		return array_merge( $basic, $advanced, $html5, $wordpress, $upload, $layout );
	}

	/**
	 * @return array<string, string>
	 */
	public function get_group_choices(): array {
		$groups       = array();
		$groups_info  = $this->get_groups();

		foreach ( $groups_info as $group_info ) {
			$group_id = string( $group_info, 'id' );
			$title    = string( $group_info, 'title' );

			$groups[ $this->get_group_key( $group_id ) ] = $title;
		}

		return $groups;
	}

	/**
	 * @param string[] $include_only_types
	 *
	 * @return array<string, Field_Meta>
	 */
	public function get_field_choices( array $include_only_types = array() ): array {
		$field_choices         = array();
		$supported_field_types = $this->get_supported_field_types();
		$groups_info           = $this->get_groups();

		foreach ( $groups_info as $group_info ) {
			$fields   = arr( $group_info, 'fields' );
			$group_id = string( $group_info, 'id' );

			$field_choices = $this->get_field_choices_recursively(
				$field_choices,
				$fields,
				$supported_field_types,
				$include_only_types,
				$group_id
			);
		}

		return $field_choices;
	}

	/**
	 * @param mixed[] $data
	 */
	public function fill_field_meta( Field_Meta $field_meta, array $data = array() ): void {
		if ( 0 === count( $data ) ) {
			$data = $this->get_field_info( $field_meta->get_field_id() );
		}

		$field_type      = string( $data, 'type' );
		$supported_types = $this->get_supported_field_types();

		$has_data          = count( $data ) > 0;
		$is_type_supported = in_array(
			$field_type,
			$supported_types,
			true
		);
		$is_supported      = $has_data && $is_type_supported;

		if ( ! $is_supported ) {
			return;
		}

		$name          = string( $data, 'name' );
		$identifier    = string( $data, 'id' );
		$choices       = arr( $data, 'options' );
		$is_multiple   = boolExtended( $data, 'multiple' );
		$save_format   = string( $data, 'save_format' );
		$is_repeatable = boolExtended( $data, 'clone' );
		$timestamp     = (bool) ( $data['timestamp'] ?? false );
		$label         = 'hidden' !== $field_type ?
			$name :
			__( 'Hidden', 'acf-views' );

		$pro_stub_types = $this->get_pro_stub_field_types();
		$is_pro_stub    = in_array(
			$field_type,
			$pro_stub_types,
			true
		);

		$is_repeatable_unsupported   = $this->is_repeatable_not_supported();
		$is_repeatable_not_supported = $is_repeatable && $is_repeatable_unsupported;

		$field_meta
			->set_is_native_type( true )
			->set_name( $name )
			->set_type( $field_type )
			->set_label( $label )
			->set_identifier( $identifier )
			->set_choices( $choices )
			->set_is_multiple( $is_multiple )
			->set_return_format( $save_format )
			->set_display_format( $save_format )
			->set_is_pro_only( $is_pro_stub || $is_repeatable_not_supported )
			->set_is_field_exist( true );

		if ( $timestamp ) {
			$field_meta->set_return_format( 'U' );
		}

		if ( key_exists( 'std', $data ) ) {
			if ( is_array( $data['std'] ) ) {
				$field_meta->set_default_value( $data['std'] );
			} else {
				$default_value = string( $data, 'std' );

				$field_meta->set_default_value( $default_value );
			}
		}

		$set_multiple = fn() => $field_meta->set_is_multiple( true );

		$type_fillers = array(
			'file'          => $set_multiple,
			'file_advanced' => $set_multiple,
			'file_upload'   => $set_multiple,
			'date'          => fn() => self::fill_date_formats( $field_meta, 'Y-m-d' ),
			'datetime'      => fn() => self::fill_date_formats( $field_meta, 'Y-m-d H:i' ),
		);

		if ( key_exists( $field_type, $type_fillers ) ) {
			$type_fillers[ $field_type ]();
		}

		if ( 'group' === $field_type ) {
			$field_meta->set_is_group( true );
		}

		/**
		 * Some fields don't require the repeater trick, as they use the HTML field with the formatted value,
		 * so markup will already include all the content.
		 */
		$field_types_without_self_repeatable = array(
			'video',
			'sidebar',
			'background',
			'oembed',
			'wysiwyg',
		);

		$is_repeater_trick_needed = ! in_array(
			$field_type,
			$field_types_without_self_repeatable,
			true
		);
		$is_self_repeatable       = $is_repeatable && $is_repeater_trick_needed;

		if ( $is_self_repeatable ) {
			if ( 'group' === $field_type ) {
				$field_meta
					->set_is_group( false )
					->set_is_repeater( true );
			} else {
				$field_meta
					->set_self_repeatable_meta( clone $field_meta )
					->set_type( 'group' );
			}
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
		$source_id = $source->get_meta_id();
		$args      = $this->get_field_request_args(
			$field_settings,
			$field_meta,
			$source,
			$source_id
		);

		if ( is_array( $local_data ) ) {
			return $this->get_local_field_value(
				$local_data,
				$field_meta,
				$is_formatted,
				$args,
				$source_id
			);
		}

		$field_id = $field_meta->get_field_id();
		$is_block = $source instanceof Block_Item;

		if ( $is_block && $is_formatted ) {
			return function_exists( 'mb_the_block_field' ) ?
				mb_the_block_field(
					$field_id,
					$args,
					false
				) :
				null;
		}

		if ( $is_block ) {
			return function_exists( 'mb_get_block_field' ) ?
				mb_get_block_field( $field_id, $args ) :
				null;
		}

		if ( $is_formatted ) {
			return $this->get_formatted_field_value(
				$field_settings,
				$field_meta,
				$source,
				$item_settings,
				$args,
				$source_id
			);
		}

		return self::get_raw_field_value(
			$field_meta,
			$args,
			$source_id
		);
	}

	public function convert_string_to_date_time( Field_Meta $field_meta, string $value ): ?DateTime {
		$date_types = array( 'date', 'datetime' );
		$type       = $field_meta->get_type();

		$is_date = in_array(
			$type,
			$date_types,
			true
		);

		if ( $is_date ) {
			$return_format = $field_meta->get_return_format();
			$date_time     = DateTime::createFromFormat( $return_format, $value );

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
		return $date_time->format( $field_meta->get_return_format() );
	}

	/**
	 * @return null|array{title:string,url:string}
	 */
	public function get_group_link_by_group_id( string $group_id ): ?array {
		$post = get_page_by_path(
			$group_id,
			OBJECT,
			'meta-box'
		);

		if ( is_object( $post ) ) {
			$edit_link = get_edit_post_link( $post->ID );

			return array(
				'title' => $post->post_title,
				'url'   => (string) $edit_link,
			);
		}

		return null;
	}

	/**
	 * @return array<string, Field_Meta>
	 */
	public function get_sub_field_choices(): array {
		$sub_field_choices     = array();
		$supported_field_types = $this->get_supported_field_types();
		$groups_info           = $this->get_groups();

		foreach ( $groups_info as $group_info ) {
			$fields = arr( $group_info, 'fields' );

			$group_id = string( $group_info, 'id' );

			foreach ( $fields as $field ) {
				$is_group = is_array( $field ) && 'group' === string( $field, 'type' );

				if ( ! $is_group ) {
					continue;
				}

				$sub_fields = arr( $field, 'fields' );
				$field_id   = string( $field, 'id' );

				$field_key = $this->get_field_key( $group_id, $field_id );

				$sub_field_choices = $this->get_field_choices_recursively(
					$sub_field_choices,
					$sub_fields,
					$supported_field_types,
					array(),
					$group_id,
					$field_key
				);
			}
		}

		return $sub_field_choices;
	}

	/**
	 * @return mixed[]|null
	 */
	public function get_group_export_data( string $group_id ): ?array {
		$post = get_page_by_path(
			$group_id,
			OBJECT,
			'meta-box'
		);

		if ( is_object( $post ) ) {
			$post_data = array(
				'post_type'    => $post->post_type,
				'post_name'    => $post->post_name,
				'post_title'   => $post->post_title,
				'post_date'    => $post->post_date,
				'post_status'  => $post->post_status,
				'post_content' => $post->post_content,
			);

			$meta_keys = self::get_export_meta_keys();

			foreach ( $meta_keys as $meta_key ) {
				$post_data[ $meta_key ] = get_post_meta(
					$post->ID,
					$meta_key,
					true
				);
			}

			return $post_data;
		}

		$logger = $this->get_logger();

		$logger->warning(
			'failed to get MetaBox group by path',
			array(
				'path' => $group_id,
			)
		);

		return null;
	}

	/**
	 * @param mixed[] $group_data
	 * @param mixed[] $meta_data
	 */
	public function import_group( array $group_data, array $meta_data ): ?string {
		$registry = self::get_registry();

		$prepared_data = is_object( $registry ) ?
			$this->prepare_group_data( $group_data ) :
			null;

		$post = is_array( $prepared_data ) ?
			$this->insert_group_post( $prepared_data ) :
			null;

		$is_ready = is_object( $post ) &&
					is_object( $registry ) &&
					method_exists( $registry, 'make' );

		if ( $is_ready ) {
			self::save_group_meta( $post->ID, $prepared_data );

			/**
			 * Manually signup in MetaBox registry,
			 * otherwise won't be available for query within this request.
			 */
			$registry->make( $prepared_data );

			return $post->post_name;
		}

		return null;
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	protected function get_groups(): array {
		if ( function_exists( 'rwmb_get_registry' ) ) {
			$meta_box_registry = rwmb_get_registry( 'meta_box' );
			$groups_info       = $meta_box_registry->all();

			$core_group_ids = array(
				'relationship-id',
				'settings-page',
				'field-group-id',
				'mbb-documentation',
				'mbup-email-confirmation',
				'mbv-template-editor',
				'mbv-settings',
				'mbv-shortcode',
			);

			$groups = array();

			foreach ( $groups_info as $group_id => $group_info ) {
				$is_core = in_array(
					$group_id,
					$core_group_ids,
					true
				);

				// only added by users.
				if ( $is_core ) {
					continue;
				}

				$groups[] = $group_info->meta_box ?? array();
			}

			return $groups;
		}

		return array();
	}

	/**
	 * @param int|string|false $source_id
	 *
	 * @return array<string,string>
	 */
	protected function get_field_request_args(
		Field_Settings $field_settings,
		Field_Meta $field_meta,
		Item_Source $source,
		&$source_id
	): array {
		$args = array();

		$is_block        = $source instanceof Block_Item;
		$is_prefixed_key = is_string( $source_id ) && false === is_numeric( $source_id ) && false === $is_block;

		if ( $is_prefixed_key ) {
			$object_types = array(
				'term_'    => 'term',
				'user_'    => 'user',
				'comment_' => 'comment',
			);

			// option pages.
			$args['object_type'] = 'setting';

			foreach ( $object_types as $prefix => $object_type ) {
				$is_matched = 0 === strpos( $source_id, $prefix );

				if ( $is_matched ) {
					$source_id           = str_replace( $prefix, '', $source_id );
					$args['object_type'] = $object_type;

					break;
				}
			}
		}

		return $args;
	}

	/**
	 * Returns the data with the existing post id (if any), so the post is updated instead of inserted.
	 *
	 * @param mixed[] $group_data
	 *
	 * @return mixed[]|null
	 */
	protected function prepare_group_data( array $group_data ): ?array {
		$post_name = stringOrNull( $group_data, 'post_name' );

		if ( is_string( $post_name ) ) {
			$existing_post = get_page_by_path(
				$post_name,
				OBJECT,
				'meta-box'
			);

			if ( $existing_post instanceof WP_Post ) {
				$group_data['ID'] = $existing_post->ID;
			}

			return $group_data;
		}

		$logger      = $this->get_logger();
		$log_context = array(
			'group_data' => $group_data,
		);

		$logger->warning( 'failed to get post_name from MetaBox group data', $log_context );

		return null;
	}

	/**
	 * @param mixed[] $group_data
	 */
	protected function insert_group_post( array $group_data ): ?WP_Post {
		$logger = $this->get_logger();

		// @phpstan-ignore-next-line
		$post_id = wp_insert_post( $group_data, true );

		if ( is_wp_error( $post_id ) ) {
			$log_context = array(
				'error_message' => $post_id->get_error_message(),
				'error_code'    => $post_id->get_error_code(),
				'group_data'    => $group_data,
			);

			$logger->warning( 'failed to insert MetaBox group', $log_context );

			return null;
		}

		$post = get_post( $post_id );

		if ( $post instanceof WP_Post ) {
			return $post;
		}

		$log_context = array(
			'post_id' => $post_id,
		);

		$logger->warning( 'failed to get MetaBox group by id', $log_context );

		return null;
	}

	/**
	 * @param array<string,Field_Meta> $field_choices
	 * @param array<string|int,mixed> $fields
	 * @param string[] $supported_field_types
	 * @param string[] $include_only_types
	 *
	 * @return array<string, Field_Meta>
	 */
	protected function get_field_choices_recursively(
		array $field_choices,
		array $fields,
		array $supported_field_types,
		array $include_only_types,
		string $group_id,
		string $parent_choice_value = ''
	): array {
		$vendor_name = $this->get_name();

		foreach ( $fields as $field ) {
			if ( false === is_array( $field ) ) {
				continue;
			}

			$field_type = string( $field, 'type' );

			$is_supported = in_array(
				$field_type,
				$supported_field_types,
				true
			);
			$is_any_type = 0 === count( $include_only_types );
			$is_listed   = in_array(
				$field_type,
				$include_only_types,
				true
			);
			$is_included = $is_any_type || $is_listed;
			$is_suitable = $is_supported && $is_included;

			if ( ! $is_suitable ) {
				continue;
			}

			$field_id = string( $field, 'id' );

			$field_key = 0 === strlen( $parent_choice_value ) ?
				$this->get_field_key( $group_id, $field_id ) :
				Field_Settings::create_field_key( $parent_choice_value, $field_id );

			$field_meta = new Field_Meta( $vendor_name, $field_id );
			$this->fill_field_meta( $field_meta, $field );

			$field_choices[ $field_key ] = $field_meta;

			$sub_fields = arr( $field, 'fields' );

			if ( count( $sub_fields ) > 0 ) {
				$field_choices = $this->get_field_choices_recursively(
					$field_choices,
					$sub_fields,
					$supported_field_types,
					$include_only_types,
					$group_id,
					$field_key
				);
			}
		}

		return $field_choices;
	}

	/**
	 * @param array<string|int,mixed> $fields
	 *
	 * @return array<string|int,mixed>
	 */
	protected function get_field_recursively( string $target_field_id, array $fields ): array {
		foreach ( $fields as $field ) {
			if ( false === is_array( $field ) ) {
				continue;
			}

			$field_id = string( $field, 'id' );

			if ( $field_id === $target_field_id ) {
				return $field;
			}

			$sub_fields = arr( $field, 'fields' );

			if ( count( $sub_fields ) > 0 ) {
				$sub_field_info = $this->get_field_recursively( $target_field_id, $sub_fields );

				if ( count( $sub_field_info ) > 0 ) {
					return $sub_field_info;
				}
			}
		}

		return array();
	}

	/**
	 * There is 'rwmb_get_field_settings' function, but it's a context specific function
	 * (required postId of the post, where current field is attached...).
	 *
	 * @return array<string|int,mixed>
	 */
	protected function get_field_info( string $target_field_id ): array {
		$groups_info = $this->get_groups();

		foreach ( $groups_info as $group_info ) {
			$fields = arr( $group_info, 'fields' );

			$data = $this->get_field_recursively( $target_field_id, $fields );

			if ( count( $data ) > 0 ) {
				return $data;
			}
		}

		return array();
	}

	/**
	 * @param mixed $raw_value
	 *
	 * @return mixed
	 */
	protected function format_group_item_value( $raw_value, Field_Settings $field_settings, Field_Meta $field_meta, Item_Source $source ) {
		$type      = $field_meta->get_type();
		$map_types = array( 'osm', 'map' );

		$is_map = in_array(
			$type,
			$map_types,
			true
		);

		/**
		 * Hand fix for maps.
		 * https://docs.metabox.io/fields/osm/#outputting-a-map-in-a-group
		 * https://support.metabox.io/topic/bug-clonable-map-field-not-displaying-data/
		 */
		if ( $is_map ) {
			$render_map_callback = 'osm' === $type ?
				array( 'RWMB_OSM_Field', 'render_map' ) :
				array( 'RWMB_Map_Field', 'render_map' );

			$field_request_args = $this->get_field_request_args(
				$field_settings,
				$field_meta,
				$source,
				$source_id
			);

			return is_callable( $render_map_callback ) ?
				call_user_func(
					$render_map_callback,
					$raw_value,
					$field_request_args
				) :
				$raw_value;
		}

		return $raw_value;
	}

	/**
	 * @param mixed $raw_value
	 *
	 * @return array<int|string,mixed>
	 */
	protected function format_group_value( $raw_value, Field_Settings $field_settings, Field_Meta $field_meta, Item_Settings $item_settings, Item_Source $source ): array {
		$raw_value = is_array( $raw_value ) ?
			$raw_value :
			array();

		$formatted_value = array();

		// repeater.
		if ( $field_meta->is_repeater() ) {
			foreach ( $raw_value as $raw_row ) {
				$raw_row = arr( $raw_row );

				$formatted_value[] = $this->format_group_row( $raw_row, $item_settings, $source );
			}

			return $formatted_value;
		}

		$self_repeatable = $field_meta->get_self_repeatable_meta();

		// self-repeatable.
		if ( null !== $self_repeatable ) {
			foreach ( $raw_value as $item ) {
				$formatted_value[] = $this->format_group_item_value(
					$item,
					$field_settings,
					$self_repeatable,
					$source
				);
			}

			return $formatted_value;
		}

		// group.
		return $this->format_group_row( $raw_value, $item_settings, $source );
	}

	/**
	 * @param array<int|string,mixed> $raw_row
	 *
	 * @return array<int|string,mixed>
	 */
	protected function format_group_row( array $raw_row, Item_Settings $item_settings, Item_Source $source ): array {
		$formatted_row = array();

		foreach ( $item_settings->repeater_fields as $repeater_field ) {
			$repeater_meta       = $repeater_field->get_field_meta();
			$repeater_field_id   = $repeater_meta->get_field_id();
			$repeater_field_name = $repeater_meta->get_name();

			$field_value = $raw_row[ $repeater_field_id ] ?? '';

			$formatted_row[ $repeater_field_name ] = $this->format_group_item_value(
				$field_value,
				$repeater_field,
				$repeater_meta,
				$source
			);
		}

		return $formatted_row;
	}

	/**
	 * Repeatable is supported only if the group field isn't a Pro stub.
	 */
	protected function is_repeatable_not_supported(): bool {
		$field_types = $this->get_registered_field_types();
		$group_type  = $field_types['group'] ?? null;

		return $group_type instanceof Pro_Stub_Field;
	}

	protected static function fill_date_formats( Field_Meta $field_meta, string $format ): void {
		$return_format = $field_meta->get_return_format();

		/**
		 * Set the default value (from MetaBox).
		 * If user changes the format using the jsOptions setting, we can't get it, so he must define 'save_format'.
		 */
		if ( '' === $return_format ) {
			$field_meta
				->set_return_format( $format )
				->set_display_format( $format );
		} elseif ( 'U' === $return_format ) {
			$field_meta->set_display_format( $format );
		}
	}

	/**
	 * @param array<string|int,mixed> $local_data
	 * @param array<string,string> $args
	 * @param int|string|false $source_id
	 *
	 * @return mixed
	 */
	protected function get_local_field_value(
		array $local_data,
		Field_Meta $field_meta,
		bool $is_formatted,
		array $args,
		$source_id
	) {
		$field_id = $field_meta->get_field_id();
		$value    = $local_data[ $field_id ] ?? null;

		$is_formatting_needed = $is_formatted &&
								function_exists( 'rwmb_get_field_settings' ) &&
								class_exists( 'RWMB_Field' ) &&
								is_callable( array( 'RWMB_Field', 'call' ) );

		if ( $is_formatting_needed ) {
			$field           = $this->get_field_info( $field_id );
			$self_repeatable = $field_meta->get_self_repeatable_meta();

			$action = null !== $self_repeatable ?
				'format_clone_value' :
				'format_single_value';

			/**
			 * @var mixed $value
			 */
			$value = RWMB_Field::call(
				$action,
				$field,
				$value,
				$args,
				$source_id
			);
		}

		return $value;
	}

	/**
	 * @param array<string,string> $args
	 * @param int|string|false $source_id
	 *
	 * @return mixed
	 */
	protected function get_formatted_field_value(
		Field_Settings $field_settings,
		Field_Meta $field_meta,
		Item_Source $source,
		?Item_Settings $item_settings,
		array $args,
		$source_id
	) {
		$field_id = $field_meta->get_field_id();

		$type = $field_meta->get_type();

		if ( 'group' === $type ) {
			$post_id = int( $source_id );

			/**
			 * Rwmb_the_value() doesn't fit for groups, repeaters and self-repeatable.
			 * Instead of looping through each field and formatting it, it returns HTML for the whole array as single string.
			 * Note: get_post_meta() works with clonable map, while rwmb_get_value not - https://support.metabox.io/topic/bug-clonable-map-field-not-displaying-data/
			 */
			$value = get_post_meta(
				$post_id,
				$field_id,
				true
			);

			// It's impossible to format the group value without the item data.
			return null !== $item_settings ?
				$this->format_group_value(
					$value,
					$field_settings,
					$field_meta,
					$item_settings,
					$source
				) :
				$value;
		}

		return function_exists( 'rwmb_the_value' ) ?
			rwmb_the_value(
				$field_id,
				$args,
				$source_id,
				false
			) :
			null;
	}

	protected static function get_registry(): ?object {
		$registry = function_exists( 'rwmb_get_registry' ) ?
			rwmb_get_registry( 'meta_box' ) :
			null;

		$is_usable = is_object( $registry ) && method_exists( $registry, 'make' );

		return $is_usable ?
			$registry :
			null;
	}

	/**
	 * @param mixed[] $group_data
	 */
	protected static function save_group_meta( int $post_id, array $group_data ): void {
		$meta_keys = self::get_export_meta_keys();

		foreach ( $meta_keys as $meta_key ) {
			if ( ! key_exists( $meta_key, $group_data ) ) {
				continue;
			}

			update_post_meta(
				$post_id,
				$meta_key,
				$group_data[ $meta_key ]
			);
		}
	}

	/**
	 * @param array<string,string> $args
	 * @param int|string|false $source_id
	 *
	 * @return mixed
	 */
	protected static function get_raw_field_value( Field_Meta $field_meta, array $args, $source_id ) {
		$field_id        = $field_meta->get_field_id();
		$self_repeatable = $field_meta->get_self_repeatable_meta();
		$map_types       = array( 'osm', 'map' );

		$self_repeatable_type = null !== $self_repeatable ?
			$self_repeatable->get_type() :
			'';

		$is_self_repeatable_map = in_array(
			$self_repeatable_type,
			$map_types,
			true
		);

		if ( $is_self_repeatable_map ) {
			// self repeatable maps can't be read via rwmb_get_value - https://support.metabox.io/topic/bug-clonable-map-field-not-displaying-data/.
			$post_id = int( $source_id );

			return get_post_meta(
				$post_id,
				$field_id,
				true
			);
		}

		return function_exists( 'rwmb_get_value' ) ?
			rwmb_get_value(
				$field_id,
				$args,
				$source_id
			) :
			null;
	}

	/**
	 * @return string[]
	 */
	protected static function get_export_meta_keys(): array {
		return array( 'settings', 'fields', 'data', 'meta_box' );
	}
}
