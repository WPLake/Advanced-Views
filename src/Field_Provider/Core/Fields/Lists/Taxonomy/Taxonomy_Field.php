<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\List_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Field;

class Taxonomy_Field extends List_Field {
	const LOOP_ITEM_NAME = 'term_item';
	const PARENT_ID      = 'parent_id';

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function get_field_description(): string {
		return 'Taxonomy terms selected in the field.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Taxonomy_Template( $this->link_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Taxonomy_Variable( $this->link_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Taxonomy_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new List_Context(
			array(
				self::VALUE => Variable_Description::string()
					->description( 'URL of the item.' ),
				Link_Field::TARGET => Variable_Description::string()
					->description( 'Target attribute: _self or _blank.' ),
				Link_Field::TITLE => Variable_Description::string()
					->description( 'Title of the item.' ),
				Link_Field::LINK_LABEL => Variable_Description::string()
					->description( 'Link text from the field settings, replaces the title when set.' ),
				self::PARENT_ID => Variable_Description::int()
					->description( 'ID of the parent term.' ),
			),
			array(
				self::VIEW_ID => Variable_Description::string()
					->description( 'Deprecated alias of layout_id.' ),
				self::LAYOUT_ID => Variable_Description::string()
					->description( 'ID of the Layout displaying the items.' ),
			),
			array(
				self::VALUE => Variable_Description::int()
					->description( 'Term ID.' ),
				self::PARENT_ID => Variable_Description::int()
					->description( 'ID of the parent term.' ),
			)
		);
	}
}
