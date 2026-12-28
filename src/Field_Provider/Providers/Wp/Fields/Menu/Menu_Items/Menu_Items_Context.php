<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Menu_Items_Context implements Field_Context_Provider {
	private Field_Context_Provider $link_provider;

	public function __construct( Field_Context_Provider $link_provider ) {
		$this->link_provider = $link_provider;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$is_external = $field_context->get_field_settings()->has_external_layout();
		$states      = array(
			Menu_Items_Field::IS_ACTIVE => Variable_Description::bool()
				->description( 'Whether the item is the current page.' ),
		);
		$link        = $is_external ?
			array(
				Markup_Field::VALUE => Variable_Description::int()
					->description( 'Menu item ID.' ),
			) :
			$this->link_provider->describe_template_variables( $field_context );
		$item        = array_merge(
			$link,
			$states,
			array(
				Menu_Items_Field::IS_CHILD_ACTIVE => Variable_Description::bool()
					->description( 'Whether any child item is the current page.' ),
				Menu_Items_Field::CHILDREN        => Variable_Description::list()
					->description( 'Child menu items.' )
					->nested( array_merge( $link, $states ) ),
			)
		);

		return array(
			Markup_Field::VALUE     => Variable_Description::list()
				->description( 'Top level menu items.' )
				->nested( $item ),
			Markup_Field::VIEW_ID   => Variable_Description::string()
				->description( 'ID of the Layout displaying the items.' ),
			Markup_Field::LAYOUT_ID => Variable_Description::string()
				->description( 'ID of the Layout displaying the items.' ),
		);
	}
}
