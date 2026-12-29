<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Settings_Vendor_Integration;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Pods_Integration extends Settings_Vendor_Integration {
	private Pods_Data_Vendor $pods_data_vendor;

	public function __construct(
		Item_Settings $item_settings,
		Layout_Settings_Storage $layouts_settings_storage,
		Field_Provider_Cluster $provider_cluster,
		Layout_Save_Actions $layouts_cpt_save_actions,
		Layout_Factory $layout_factory,
		Layout_Renderer $layout_renderer,
		Pods_Data_Vendor $pods_data_vendor,
		Layout_Shortcode_Renderer $layout_shortcode,
		Cpt_Theme_Settings $settings,
		Layout_Cpt $layouts_cpt,
		Html_Renderer $html_renderer
	) {
		parent::__construct(
			$item_settings,
			$layouts_settings_storage,
			$provider_cluster,
			$layouts_cpt_save_actions,
			$layout_factory,
			$layout_renderer,
			$pods_data_vendor,
			$layout_shortcode,
			$settings,
			$layouts_cpt,
			$html_renderer
		);

		$this->pods_data_vendor = $pods_data_vendor;
	}

	public function add_tab_to_meta_group(): void {
		$append_related_block = function ( string $output, string $view_file ): string {
			$related_block = $this->create_related_block( $view_file );

			return $output . $related_block;
		};

		self::add_filter( 'pods_view_output', $append_related_block, 10, 2 );
	}

	public function add_column_to_list_table(): void {
		$add_views_column = function ( array $options ): array {
			$page = Query_Arguments::get_string_for_non_action( 'page' );

			if ( 'pods' === $page ) {
				return $this->append_views_column( $options );
			}

			return $options;
		};

		self::add_filter( 'pods_ui_pre_init', $add_views_column );
	}

	public function get_vendor_name(): string {
		return Pods_Data_Vendor::NAME;
	}

	protected function get_vendor_post_type(): string {
		return '_pods_group';
	}

	/**
	 * @return mixed[]
	 */
	protected function get_group_fields( WP_Post $wp_post ): array {
		$group = self::load_group( $wp_post->ID );

		if ( is_object( $group ) ) {
			$pod_name = $this->get_group_pod_name( $group );

			if ( is_string( $pod_name ) ) {
				return self::get_fields_args( $group, $pod_name );
			}
		}

		return array();
	}

	/**
	 * @param array<string,mixed> $options
	 *
	 * @return array<string,mixed>
	 */
	protected function append_views_column( array $options ): array {
		$options['fields']           = arr( $options, 'fields' );
		$options['fields']['manage'] = arr( $options['fields'], 'manage' );
		$options['data']             = arr( $options, 'data' );

		$options['fields']['manage']['acf_views'] = array(
			'label' => __( 'Assigned to View', 'acf-views' ),
			'width' => '20%',
			'type'  => 'raw',
		);

		foreach ( $options['data'] as &$item ) {
			if ( is_array( $item ) ) {
				$item['acf_views'] = $this->render_views_cell( $item );
			}
		}

		return $options;
	}

	/**
	 * @param array<int|string,mixed> $item
	 */
	protected function render_views_cell( array $item ): string {
		// post, page, taxonomy.
		$name = string( $item, 'name' );

		$pod_object    = $item['pod_object'] ?? null;
		$related_views = $this->get_related_acf_views( $name, $pod_object );

		$nodes = $this->related_acf_views_nodes( null, true, $related_views );

		return $this->html_renderer->render_html( ...$nodes );
	}

	protected function create_related_block( string $view_file ): string {
		$pod = self::get_pod_by_file( $view_file );

		if ( is_object( $pod ) ) {
			return $this->render_postbox( $pod );
		}

		return '';
	}

	protected function get_group_pod_name( object $group ): ?string {
		$pod = method_exists( $group, 'get_parent_object' ) ?
			$group->get_parent_object() :
			null;

		if ( is_object( $pod ) && method_exists( $pod, 'get_args' ) ) {
			return $this->get_pod_name( $pod );
		}

		return null;
	}

	protected function get_pod_name( object $pod ): string {
		$args = method_exists( $pod, 'get_args' ) ?
			$pod->get_args() :
			array();
		$args = is_array( $args ) ?
			$args :
			array();

		return string( $args, 'name' );
	}

	/**
	 * @param mixed[] $field
	 */
	protected function get_group_key_by_from_post( WP_Post $wp_post, array $field ): string {
		// filled in $this->getGroupFields() method.
		$pod_type = string( $field, '_pod_name' );

		$group_id = Pods_Data_Vendor::get_pods_group_id( $pod_type, $wp_post->post_name );

		return $this->pods_data_vendor->get_group_key( $group_id );
	}

	/**
	 * @param array<string,mixed> $field
	 */
	protected function fill_field_id_and_type( array $field, string &$field_id, string &$field_type ): void {
		// filled in $this->getGroupFields() method.
		$pod_type = string( $field, '_pod_name' );
		$name     = string( $field, 'name' );

		$field_type = string( $field, 'type' );
		$field_id   = Pods_Data_Vendor::get_pods_field_id( $pod_type, $name );
	}

	protected function render_postbox( object $pod ): string {
		$pod_name    = $this->get_pod_name( $pod );
		$postbox_tag = $this->related_postbox_tag( $pod_name, $pod );

		$tags = tag( 'div' )
			->attributes(
				array(
					'class' => array(
						'advanced-views',
						'postbox-container',
					),
					'style' => array(
						'width'  => '70%',
						'margin' => '100px 0 0',
					),
				)
			)
			->content( $postbox_tag );

		return $this->html_renderer->render_html( $tags );
	}

	/**
	 * @param object $pod
	 */
	protected function related_postbox_tag( string $pod_name, $pod ): Html_Tag {
		$related_views = $this->get_related_acf_views( $pod_name, $pod );

		$title   = __( 'Advanced Views', 'acf-views' );
		$heading = tag( 'h4' )
			->attributes( array( 'class' => 'advanced-views__heading' ) )
			->content(
				$title
			);

		$views_nodes = $this->related_acf_views_nodes( null, false, $related_views );
		$links_tag   = self::add_new_links_tag( $pod );

		$nodes = array(
			$heading,
			...$views_nodes,
			$links_tag,
		);

		return tag( 'div' )
			->attributes(
				array(
					'class' => array(
						'postbox',
						'pods-no-toggle',
					),
					'style' => array( 'padding' => '0 20px 20px' ),
				)
			)
			->content( ...$nodes );
	}

	/**
	 * @param object $pod
	 */
	protected static function add_new_links_tag( $pod ): ?Html_Tag {
		$links = self::create_add_new_links( $pod );

		if ( method_exists( $pod, 'get_groups' ) ) {
			return tag( 'div' )
				->attributes(
					array(
						'style' => array(
							'display'   => 'flex',
							'gap'       => '10px',
							'flex-wrap' => 'wrap',
							'margin'    => '20px 0 0',
						),
					)
				)
				->content( ...$links );
		}

		return null;
	}

	/**
	 * @param mixed $pod
	 *
	 * @return Layout_Settings[]
	 */
	protected function get_related_acf_views( string $pod_name, $pod ): array {
		if ( is_object( $pod ) && method_exists( $pod, 'get_groups' ) ) {
			$groups = $pod->get_groups();
			$views  = array();

			foreach ( $groups as $group ) {
				$group_views = $this->get_group_views( $pod_name, $group );

				if ( false === is_array( $group_views ) ) {
					return array();
				}

				$views = array_merge( $views, $group_views );
			}

			// several groups may have the same View, so we need to remove duplicates
			// it works, as ViewData for the same id has the same instance.
			$unique_views = array_unique( $views, SORT_REGULAR );

			return array_values( $unique_views );
		}

		return array();
	}

	/**
	 * @param mixed $group
	 *
	 * @return ?Layout_Settings[]
	 */
	protected function get_group_views( string $pod_name, $group ): ?array {
		$group_info = self::get_group_args( $group );

		if ( is_array( $group_info ) ) {
			$group_name = string( $group_info, 'name' );
			$group_id   = Pods_Data_Vendor::get_pods_group_id( $pod_name, $group_name );
			$group_key  = $this->pods_data_vendor->get_group_key( $group_id );

			$views_storage = $this->get_views_data_storage();

			return $views_storage->get_all_with_meta_group_in_use( $group_key );
		}

		return null;
	}

	/**
	 * @return Html_Tag[]
	 */
	protected static function create_add_new_links( object $pod ): array {
		$links      = array();
		$pod_groups = method_exists( $pod, 'get_groups' ) ?
			$pod->get_groups() :
			array();

		foreach ( $pod_groups as $group ) {
			$group_info = self::get_group_args( $group );

			if ( is_array( $group_info ) ) {
				$group_title = string( $group_info, 'label' );
				$link_title  = sprintf( ' %s', $group_title );
				$group_id    = int( $group_info, 'id' );

				$links[] = self::add_new_link_tag( $group_id, $link_title );
			}
		}

		return $links;
	}

	/**
	 * @param mixed $group
	 *
	 * @return ?array<string,mixed>
	 */
	protected static function get_group_args( $group ): ?array {
		if ( is_object( $group ) && method_exists( $group, 'get_args' ) ) {
			$group_args = $group->get_args();

			return is_array( $group_args ) ?
				$group_args :
				array();
		}

		return null;
	}

	protected static function get_pod_by_file( string $view_file ): ?object {
		$setup_position = strpos( $view_file, 'pods/ui/admin/setup-edit.php' );

		if ( is_int( $setup_position ) ) {
			$id = Query_Arguments::get_string_for_non_action( 'id' );

			return self::load_pod( $id );
		}

		return null;
	}

	protected static function load_group( int $id ): ?object {
		$pods_api = function_exists( 'pods_api' ) ?
			pods_api() :
			null;

		if ( is_object( $pods_api ) && method_exists( $pods_api, 'load_group' ) ) {
			$group_args = array(
				'id' => $id,
			);
			$group      = $pods_api->load_group( $group_args );

			$is_valid = is_object( $group ) &&
						method_exists( $group, 'get_fields' ) &&
						method_exists( $group, 'get_parent_object' );

			return $is_valid ?
				$group :
				null;
		}

		return null;
	}

	/**
	 * @return mixed[]
	 */
	protected static function get_fields_args( object $group, string $pod_name ): array {
		$fields     = array();
		$pod_fields = method_exists( $group, 'get_fields' ) ?
			$group->get_fields() :
			array();
		$pod_fields = is_iterable( $pod_fields ) ?
			$pod_fields :
			array();

		foreach ( $pod_fields as $field ) {
			$field_args = self::get_field_args( $field, $pod_name );

			if ( is_array( $field_args ) ) {
				$fields[] = $field_args;
			}
		}

		return $fields;
	}

	/**
	 * @param mixed $field
	 *
	 * @return ?array<string,mixed>
	 */
	protected static function get_field_args( $field, string $pod_name ): ?array {
		if ( is_object( $field ) && method_exists( $field, 'get_args' ) ) {
			$field_args = $field->get_args();
			$field_args = is_array( $field_args ) ?
				$field_args :
				array();

			// to be used in fillFieldIdAndType.
			$field_args['_pod_name'] = $pod_name;

			return $field_args;
		}

		return null;
	}

	protected static function load_pod( string $id ): ?object {
		$pods_api = function_exists( 'pods_api' ) ?
			pods_api() :
			null;

		$is_loadable = is_object( $pods_api ) &&
						method_exists( $pods_api, 'load_pod' ) &&
						strlen( $id ) > 0;

		if ( $is_loadable ) {
			$pod_args = array(
				'id' => $id,
			);
			$pod      = $pods_api->load_pod( $pod_args );

			$is_valid = is_object( $pod ) && method_exists( $pod, 'get_args' );

			return $is_valid ?
				$pod :
				null;
		}

		return null;
	}
}
