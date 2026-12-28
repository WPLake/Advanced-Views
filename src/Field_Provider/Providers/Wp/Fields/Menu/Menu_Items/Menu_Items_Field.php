<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Menu_Items_Field implements Markup_Field {
	use Markup_Field_Base;


	const IS_ACTIVE       = 'isActive';
	const IS_CHILD_ACTIVE = 'isChildActive';
	const CHILDREN        = 'children';

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function get_field_description(): string {
		return 'Items of a WordPress menu.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Menu_Items_Template( $this->link_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Menu_Items_Variable( $this->link_field );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Menu_Items_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Menu_Items_Context( $this->link_field->get_context_provider() );
	}
}
