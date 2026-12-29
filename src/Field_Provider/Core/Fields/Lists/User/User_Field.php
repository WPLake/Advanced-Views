<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\List_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Field;

class User_Field extends List_Field {
	const LOOP_ITEM_NAME = 'user_item';

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function get_template_provider(): Field_Template_Provider {
		return new User_Template( $this->link_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new User_Variable( $this->link_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new User_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return $this->create_context_provider( __( 'Users selected in the field.', 'acf-views' ) );
	}

	protected function create_context_provider( string $description ): List_Context {
		$item_variables          = array(
			self::VALUE => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL )
				->description( __( 'URL of the item.', 'acf-views' ) ),
			Link_Field::TARGET => Variable_Description::string()
				->example( Variable_Description::EXAMPLE_TARGET )
				->description( __( 'Target attribute: _self or _blank.', 'acf-views' ) ),
			Link_Field::TITLE => Variable_Description::string()
				->description( __( 'Title of the item.', 'acf-views' ) ),
			Link_Field::LINK_LABEL => Variable_Description::string()
				->description( __( 'Link text from the field settings, replaces the title when set.', 'acf-views' ) ),
		);
		$common_variables        = array(
			self::VIEW_ID => Variable_Description::string()
				->description( __( 'Deprecated alias of layout_id.', 'acf-views' ) ),
			self::LAYOUT_ID => Variable_Description::string()
				->description( __( 'ID of the Layout displaying the items.', 'acf-views' ) ),
		);
		$external_item_variables = array(
			self::VALUE => Variable_Description::int()
				->description( __( 'User ID.', 'acf-views' ) ),
		);

		return new List_Context(
			$description,
			$item_variables,
			$common_variables,
			$external_item_variables
		);
	}
}
