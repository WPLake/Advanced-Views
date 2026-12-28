<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

final class Menu_Items_Field implements Markup_Field {
	use Markup_Field_Base;


	const IS_ACTIVE       = 'isActive';
	const IS_CHILD_ACTIVE = 'isChildActive';
	const CHILDREN        = 'children';

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function get_template_provider(): Template_Provider {
		return new Menu_Items_Template_Provider( $this->link_field );
	}

	public function get_variable_provider(): Variable_Provider {
		return new Menu_Items_Variable_Provider( $this->link_field );
	}

	public function get_settings_provider(): Settings_Provider {
		return new Menu_Items_Settings_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Menu_Items_Context_Provider( $this->link_field->get_context_provider() );
	}
}
