<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Menu_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable_Provider;

class Post_Menu_Link_Variable_Provider extends Link_Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value     = $field_value->get_value();
		$menu_item = self::get_post( $value );

		$is_menu_item = is_object( $menu_item ) && 'nav_menu_item' === $menu_item->post_type;
		$field_args   = $is_menu_item ?
			self::get_menu_item_info( $menu_item ) :
			array();

		$field_value->set_value( $field_args );

		return parent::get_template_variables( $field_value );
	}
}
