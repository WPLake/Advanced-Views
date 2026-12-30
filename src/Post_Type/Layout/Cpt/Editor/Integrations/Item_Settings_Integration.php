<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Cpt\Editor\Integrations;

use Org\Wplake\Advanced_Views\Plugin\Acf\Field_Settings_Overrider;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups\Acf_Integration_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Field_Choice_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Layout_Cpt;

defined( 'ABSPATH' ) || exit;

class Item_Settings_Integration extends Acf_Integration_Base {
	private Field_Choice_Provider $choice_provider;

	public function __construct( Layout_Cpt $layout_cpt, Field_Choice_Provider $choice_provider ) {
		parent::__construct( $layout_cpt->cpt_name() );

		$this->choice_provider = $choice_provider;
	}

	/**
	 * @return array<string,callable(): array<int|string,string|array<string,string>>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Item_Settings::FIELD_GROUP =>
				fn() => $this->choice_provider->get_group_choices(),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Field_Settings_Overrider::bind_field_choices( Item_Settings::class, $choices_callbacks );
	}
}
