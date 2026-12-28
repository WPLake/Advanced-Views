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
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

class Menu_Items_Variable_Provider implements Variable_Provider {
	use Wp_Object_Loader;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value->get_context()->get_field_settings()->get_short_unique_acf_view_id();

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
		$item_args = $this->get_item_twig_args(
			null,
			array(),
			$field_value,
			true
		);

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

		$children = array();
		$items    = array();

		foreach ( $menu_items as $menu_item ) {
			if ( ! $menu_item->menu_item_parent ) {
				continue;
			}

			$children[ $menu_item->menu_item_parent ][] = $menu_item;
		}

		foreach ( $menu_items as $menu_item ) {
			// top level only.
			if ( $menu_item->menu_item_parent ) {
				continue;
			}

			$items[] = $this->get_item_twig_args(
				$menu_item,
				$children[ $menu_item->ID ] ?? array(),
				$field_value
			);
		}

		return $items;
	}

	/**
	 * @param WP_Post[] $children
	 *
	 * @return array<string,mixed>
	 */
	protected function get_item_twig_args(
		?WP_Post $wp_post,
		array $children,
		Raw_Field_Value $field_value,
		bool $is_for_validation = false
	): array {
		if ( $field_value->get_context()->get_field_settings()->has_external_layout() ) {
			$args = array(
				Markup_Field::VALUE           => 0,
				Menu_Items_Field::IS_ACTIVE       => false,
				Menu_Items_Field::IS_CHILD_ACTIVE => false,
				Menu_Items_Field::CHILDREN        => array(),
			);

			if ( $is_for_validation ) {
				return $args;
			}

			$is_child_active     = false;
			$args[ Markup_Field::VALUE ] = $wp_post instanceof WP_Post ?
				$wp_post->ID :
				0;

			foreach ( $children as $child ) {
				$is_sub_active = self::is_active_item( $child );

				$args[ Menu_Items_Field::CHILDREN ][] = array(
					Markup_Field::VALUE     => $child->ID,
					Menu_Items_Field::IS_ACTIVE => $is_sub_active,
				);

				$is_child_active = $is_child_active || $is_sub_active;
			}

			return array_merge(
				$args,
				array(
					Menu_Items_Field::IS_ACTIVE       => $wp_post instanceof WP_Post && self::is_active_item( $wp_post ),
					Menu_Items_Field::IS_CHILD_ACTIVE => $is_child_active,
				)
			);
		}

		$link_args = $wp_post instanceof WP_Post ?
			self::get_menu_item_info( $wp_post ) :
			array();

		$field_value->set_value( $link_args );

		$args = ! $is_for_validation ?
			$this->link_field->get_variable_provider()->get_template_variables( $field_value ) :
			$this->link_field->get_variable_provider()->get_validation_template_variables( $field_value );

		$args = array_merge(
			$args,
			array(
				Menu_Items_Field::IS_ACTIVE       => false,
				Menu_Items_Field::IS_CHILD_ACTIVE => false,
				Menu_Items_Field::CHILDREN        => array(),
			)
		);

		if ( $is_for_validation ) {
			$child_args = $this->link_field->get_variable_provider()->get_validation_template_variables( $field_value );

			$args[ Menu_Items_Field::CHILDREN ][] = array_merge(
				$child_args,
				array(
					Menu_Items_Field::IS_ACTIVE => false,
				)
			);

			return $args;
		}

		$is_child_active = false;

		foreach ( $children as $child_menu_item ) {
			$link_args = self::get_menu_item_info( $child_menu_item );

			$field_value->set_value( $link_args );

			$child_args = $this->link_field->get_variable_provider()->get_template_variables( $field_value );

			$is_sub_active = self::is_active_item( $child_menu_item );

			$args[ Menu_Items_Field::CHILDREN ][] = array_merge(
				$child_args,
				array(
					Menu_Items_Field::IS_ACTIVE => $is_sub_active,
				)
			);

			$is_child_active = $is_child_active || $is_sub_active;
		}

		return array_merge(
			$args,
			array(
				Menu_Items_Field::IS_ACTIVE       => $wp_post instanceof WP_Post && self::is_active_item( $wp_post ),
				Menu_Items_Field::IS_CHILD_ACTIVE => $is_child_active,
			)
		);
	}

	protected static function is_active_item( WP_Post $wp_post ): bool {
		$posts_page_id = get_option( 'page_for_posts' );
		$posts_page_id = is_numeric( $posts_page_id ) ?
			(int) $posts_page_id :
			0;

		$object_id = int( $wp_post, 'object_id' );

		// active if the current menu is for current page, or
		// the current menu for blog and the current page is post or
		// the current menu for blog and the current page is author page
		// the current menu for blog and the current page is category page.

		if ( ( 0 !== $object_id && get_queried_object_id() === $object_id ) ||
			( $object_id === $posts_page_id && is_singular( 'post' ) ) ||
			( $object_id === $posts_page_id && is_author() ) ||
			( $object_id === $posts_page_id && is_category() ) ) {
			return true;
		}

		return false;
	}
}
