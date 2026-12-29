<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Menu_Items_Context implements Field_Context_Provider {
	private Field_Context_Provider $link_provider;

	public function __construct( Field_Context_Provider $link_provider ) {
		$this->link_provider = $link_provider;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = $this->get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( __( 'Items of a WordPress menu.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_link_variables( Field_Context $field_context ): array {
		if ( $field_context->get_field_settings()->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => Variable_Description::int()
					->description( __( 'Menu item ID.', 'acf-views' ) ),
			);
		}

		$link = $this->link_provider->describe_template_variable( $field_context );

		return $link->nested ?? array();
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_nested_variables( Field_Context $field_context ): array {
		$link_variables = $this->get_link_variables( $field_context );
		$item_variables = self::get_item_variables( $link_variables );

		return array(
			Markup_Field::VALUE     => Variable_Description::list()
				->description( __( 'Top level menu items.', 'acf-views' ) )
				->nested( $item_variables ),
			Markup_Field::VIEW_ID   => Variable_Description::string()
				->description( __( 'Deprecated alias of layout_id.', 'acf-views' ) ),
			Markup_Field::LAYOUT_ID => Variable_Description::string()
				->description( __( 'ID of the Layout displaying the items.', 'acf-views' ) ),
		);
	}

	/**
	 * @param array<string,Variable_Description> $link_variables
	 *
	 * @return array<string,Variable_Description>
	 */
	protected static function get_item_variables( array $link_variables ): array {
		$state_variables = array(
			Menu_Items_Field::IS_ACTIVE => Variable_Description::bool()
				->description( __( 'Whether the item is the current page.', 'acf-views' ) ),
		);
		$child_variables = array_merge( $link_variables, $state_variables );
		$tree_variables  = array(
			Menu_Items_Field::IS_CHILD_ACTIVE => Variable_Description::bool()
				->description( __( 'Whether any child item is the current page.', 'acf-views' ) ),
			Menu_Items_Field::CHILDREN        => Variable_Description::list()
				->description( __( 'Child menu items.', 'acf-views' ) )
				->nested( $child_variables ),
		);

		return array_merge(
			$link_variables,
			$state_variables,
			$tree_variables
		);
	}
}
