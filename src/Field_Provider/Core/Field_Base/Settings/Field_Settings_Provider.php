<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;

defined( 'ABSPATH' ) || exit;

interface Field_Settings_Provider {
	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array;

	public function is_sub_fields_supported(): bool;

	/**
	 * @return string[]
	 */
	public function get_front_assets( Field_Settings $field_settings ): array;
}
