<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Integrations;

use Org\Wplake\Advanced_Views\Plugin\Acf\Field_Settings_Overrider;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups\Acf_Integration_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Field_Choice_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

defined( 'ABSPATH' ) || exit;

final class Post_Selection_Settings_Integration extends Acf_Integration_Base {
	private Field_Choice_Provider $choice_provider;
	private Engines_Storage $engines_storage;

	public function __construct(
		Selection_Cpt $selection_cpt,
		Field_Choice_Provider $choice_provider,
		Engines_Storage $engines_storage
	) {
		parent::__construct( $selection_cpt->cpt_name() );

		$this->choice_provider = $choice_provider;
		$this->engines_storage  = $engines_storage;
	}

	/**
	 * @return array<string,callable(): array<int|string,string|array<string,string>>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Post_Selection_Settings::FIELD_ORDER_BY_META_FIELD_GROUP =>
				fn() => $this->choice_provider->get_group_choices( true ),
			Post_Selection_Settings::FIELD_ORDER_BY_META_FIELD_KEY =>
				fn() => $this->choice_provider->get_field_choices( true ),
			Post_Selection_Settings::FIELD_POST_TYPES      =>
				fn() => $this->get_post_type_choices(),
			Post_Selection_Settings::FIELD_POST_STATUSES   =>
				fn() => self::get_post_status_choices(),
			Post_Selection_Settings::FIELD_TEMPLATE_ENGINE =>
				fn() => $this->engines_storage->get_choices(),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Field_Settings_Overrider::bind_field_choices( Post_Selection_Settings::class, $choices_callbacks );
	}

	/**
	 * @return string[]
	 */
	protected static function get_post_status_choices(): array {
		return get_post_statuses();
	}
}
