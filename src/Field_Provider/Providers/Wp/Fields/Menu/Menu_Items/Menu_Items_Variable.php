<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;
use WP_Term;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Menu_Items_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		$args = array(
			Markup_Field::VALUE     => array(),
			Markup_Field::VIEW_ID   => $layout_id,
			Markup_Field::LAYOUT_ID => $layout_id,
		);

		$value = $field_value->get_value();
		$menu  = self::get_term( $value, 'nav_menu' );

		if ( is_object( $menu ) ) {
			$args[ Markup_Field::VALUE ] = $this->get_menu_items_args( $menu, $field_value );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$item_args = $this->get_validation_item_twig_args( $field_value );

		return array(
			Markup_Field::VALUE => array(
				$item_args,
			),
		);
	}

	/**
	 * @return array<int, array<string,mixed>>
	 */
	protected function get_menu_items_args( WP_Term $menu, Raw_Field_Value $field_value ): array {
		$menu_items = wp_get_nav_menu_items( $menu->term_id );
		$menu_items = is_array( $menu_items ) ?
			$menu_items :
			array();

		$children = self::group_child_items( $menu_items );
		$items    = array();

		foreach ( $menu_items as $menu_item ) {
			// top level only.
			if ( ! $menu_item->menu_item_parent ) {
				$items[] = $this->get_item_twig_args(
					$menu_item,
					$children[ $menu_item->ID ] ?? array(),
					$field_value
				);
			}
		}

		return $items;
	}

	/**
	 * @param WP_Post[] $children
	 *
	 * @return array<string,mixed>
	 */
	protected function get_item_twig_args( WP_Post $wp_post, array $children, Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		return $field_settings->has_external_layout() ?
			self::get_id_item_args( $wp_post, $children ) :
			$this->get_link_item_args( $wp_post, $children, $field_value );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_validation_item_twig_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE               => 0,
				Menu_Items_Field::IS_ACTIVE       => false,
				Menu_Items_Field::IS_CHILD_ACTIVE => false,
				Menu_Items_Field::CHILDREN        => array(),
			);
		}

		return $this->get_validation_link_item_args( $field_value );
	}

	/**
	 * @param WP_Post[] $children
	 *
	 * @return array<string,mixed>
	 */
	protected function get_link_item_args( WP_Post $wp_post, array $children, Raw_Field_Value $field_value ): array {
		$args        = $this->get_link_variables( $wp_post, $field_value );
		$child_items = array();

		foreach ( $children as $child ) {
			$child_args    = $this->get_link_variables( $child, $field_value );
			$activity_args = array(
				Menu_Items_Field::IS_ACTIVE => self::is_active_item( $child ),
			);

			$child_items[] = array_merge( $child_args, $activity_args );
		}

		$item_args = self::compose_activity_args( $wp_post, $child_items );

		return array_merge( $args, $item_args );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_validation_link_item_args( Raw_Field_Value $field_value ): array {
		$field_value->set_value( array() );

		$link_provider = $this->link_field->get_variable_provider();
		$args          = $link_provider->get_validation_template_variables( $field_value );
		$child_args    = $link_provider->get_validation_template_variables( $field_value );

		$child_items = array(
			array_merge(
				$child_args,
				array(
					Menu_Items_Field::IS_ACTIVE => false,
				)
			),
		);
		$item_args   = array(
			Menu_Items_Field::IS_ACTIVE       => false,
			Menu_Items_Field::IS_CHILD_ACTIVE => false,
			Menu_Items_Field::CHILDREN        => $child_items,
		);

		return array_merge( $args, $item_args );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_link_variables( WP_Post $menu_item, Raw_Field_Value $field_value ): array {
		$link_args = self::get_menu_item_info( $menu_item );

		$field_value->set_value( $link_args );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	/**
	 * @param WP_Post[] $menu_items
	 *
	 * @return array<int, WP_Post[]>
	 */
	protected static function group_child_items( array $menu_items ): array {
		$children = array();

		foreach ( $menu_items as $menu_item ) {
			$parent_id = int( $menu_item, 'menu_item_parent' );

			if ( 0 !== $parent_id ) {
				$children[ $parent_id ][] = $menu_item;
			}
		}

		return $children;
	}

	/**
	 * @param WP_Post[] $children
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_id_item_args( WP_Post $wp_post, array $children ): array {
		$child_items = array();

		foreach ( $children as $child ) {
			$child_items[] = array(
				Markup_Field::VALUE         => $child->ID,
				Menu_Items_Field::IS_ACTIVE => self::is_active_item( $child ),
			);
		}

		$id_args       = array(
			Markup_Field::VALUE => $wp_post->ID,
		);
		$activity_args = self::compose_activity_args( $wp_post, $child_items );

		return array_merge( $id_args, $activity_args );
	}

	/**
	 * @param array<int, array<string,mixed>> $child_items
	 *
	 * @return array<string,mixed>
	 */
	protected static function compose_activity_args( WP_Post $wp_post, array $child_items ): array {
		$child_states = array_column( $child_items, Menu_Items_Field::IS_ACTIVE );

		return array(
			Menu_Items_Field::IS_ACTIVE       => self::is_active_item( $wp_post ),
			Menu_Items_Field::IS_CHILD_ACTIVE => in_array( true, $child_states, true ),
			Menu_Items_Field::CHILDREN        => $child_items,
		);
	}

	protected static function is_active_item( WP_Post $wp_post ): bool {
		$posts_page_id = get_option( 'page_for_posts' );
		$posts_page_id = is_numeric( $posts_page_id ) ?
			(int) $posts_page_id :
			0;

		$object_id  = int( $wp_post, 'object_id' );
		$queried_id = get_queried_object_id();

		// active if the menu item is for the current page,
		// or it's for the blog and the current page is a post, author or category page.
		$is_current_page = 0 !== $object_id && $queried_id === $object_id;
		$is_blog_section = is_singular( 'post' ) || is_author() || is_category();

		return $is_current_page || ( $object_id === $posts_page_id && $is_blog_section );
	}
}
