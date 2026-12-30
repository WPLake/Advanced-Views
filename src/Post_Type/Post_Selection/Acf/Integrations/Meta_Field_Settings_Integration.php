<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Integrations;

use Org\Wplake\Advanced_Views\Plugin\Acf\Field_Settings_Overrider;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups\Acf_Integration_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Field_Choice_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta\Meta_Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;

defined( 'ABSPATH' ) || exit;

class Meta_Field_Settings_Integration extends Acf_Integration_Base {
	private Field_Choice_Provider $choice_provider;

	public function __construct( Selection_Cpt $selection_cpt, Field_Choice_Provider $choice_provider ) {
		parent::__construct( $selection_cpt->cpt_name() );

		$this->choice_provider = $choice_provider;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_value_type_choices(): array {
		return array(
			Meta_Field_Settings::VALUE_TYPE_LITERAL => __( 'Static', 'acf-views' ),
			Meta_Field_Settings::VALUE_TYPE_DYNAMIC => __( 'Dynamic', 'acf-views' ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_dynamic_source_choices(): array {
		return array(
			''                                            => __( 'Select', 'acf-views' ),
			Meta_Field_Settings::DYNAMIC_VALUE_POST       => __( 'Context post ID', 'acf-views' ),
			Meta_Field_Settings::DYNAMIC_VALUE_POST_FIELD => __( 'Context post field', 'acf-views' ),
			Meta_Field_Settings::DYNAMIC_VALUE_NOW        => __( 'Current date/time', 'acf-views' ),
			Meta_Field_Settings::DYNAMIC_VALUE_QUERY      => __( 'URL parameter', 'acf-views' ),
			Meta_Field_Settings::DYNAMIC_VALUE_CUSTOM_ARGUMENT => __( 'Shortcode argument', 'acf-views' ),
		);
	}

	/**
	 * @return array<string,callable(): array<int|string,string|array<string,string>>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Meta_Field_Settings::FIELD_GROUP              =>
				fn() => $this->choice_provider->get_group_choices( true ),
			Meta_Field_Settings::FIELD_FIELD_KEY          =>
				fn() => $this->choice_provider->get_field_choices( true ),
			Meta_Field_Settings::FIELD_VALUE_TYPE         =>
				fn() => $this->get_value_type_choices(),
			Meta_Field_Settings::FIELD_DYNAMIC_POST_GROUP =>
				fn() => $this->choice_provider->get_group_choices( true ),
			Meta_Field_Settings::FIELD_DYNAMIC_POST_FIELD =>
				fn() => $this->choice_provider->get_field_choices( true ),
			Meta_Field_Settings::FIELD_DYNAMIC_SOURCE     =>
				fn() => self::get_dynamic_source_choices(),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Field_Settings_Overrider::bind_field_choices( Meta_Field_Settings::class, $choices_callbacks );
	}
}
