<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups;

use Org\Wplake\Advanced_Views\Plugin\Acf\Acf_Utils;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Mount_Point_Settings;

defined( 'ABSPATH' ) || exit;

class Mount_Point_Settings_Integration extends Acf_Integration_Base {
	/**
	 * @return array<string,callable(): array<string,string>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Mount_Point_Settings::FIELD_POST_TYPES =>
				fn() => $this->get_post_type_choices(),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Acf_Utils::bind_field_choices( Mount_Point_Settings::class, $choices_callbacks );
	}
}
