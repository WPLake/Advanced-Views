<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base;


defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

interface Markup_Field {
	const VALUE     = 'value';
	const VIEW_ID   = 'view_id';
	const LAYOUT_ID = 'layout_id';
	const LABEL     = 'label';

	/**
	 * Overview of the field's purpose, a part of the template variables description.
	 */
	public function get_field_description(): string;

	public function get_template_provider(): Field_Template_Provider;

	public function get_variable_provider(): Field_Variable_Provider;

	public function get_context_provider(): Field_Context_Provider;

	public function get_settings_provider(): Field_Settings_Provider;
}
