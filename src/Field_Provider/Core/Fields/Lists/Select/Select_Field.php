<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\List_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Field;

final class Select_Field extends List_Field {
	const LOOP_ITEM_NAME = 'choice_item';
	const TITLE          = 'title';
	const CHOICES        = 'choices';

	public function get_template_provider(): Field_Template_Provider {
		return new Select_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Select_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		$item_variables   = array(
			self::TITLE => Variable_Description::string()
				->description( __( 'Choice label.', 'acf-views' ) ),
			self::VALUE => Variable_Description::string()->example( 'option' )
				->description( __( 'Stored choice key.', 'acf-views' ) ),
		);
		$common_variables = array(
			self::CHOICES => Variable_Description::object()->example( array( 'option' => 'Option' ) )
				->description( __( 'All choices of the field: value => label.', 'acf-views' ) ),
		);

		return new List_Context(
			__( 'Choices selected from a predefined list.', 'acf-views' ),
			$item_variables,
			$common_variables
		);
	}
}
