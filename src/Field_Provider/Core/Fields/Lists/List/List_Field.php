<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

abstract class List_Field implements Markup_Field {
	use Markup_Field_Base;


	const LOOP_ITEM_NAME    = 'item';
	const OPTIONS_DELIMITER = 'options_delimiter';

	public function get_template_provider(): Field_Template_Provider {
		return new List_Template();
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new List_Settings();
	}
}
