<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Integrations;

use Org\Wplake\Advanced_Views\Plugin\Acf\Field_Settings_Overrider;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups\Acf_Integration_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Field_Choice_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Tax\Tax_Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;

defined( 'ABSPATH' ) || exit;

class Tax_Field_Settings_Integration extends Acf_Integration_Base {
	private Field_Choice_Provider $choice_provider;

	public function __construct( Selection_Cpt $selection_cpt, Field_Choice_Provider $choice_provider ) {
		parent::__construct( $selection_cpt->cpt_name() );

		$this->choice_provider = $choice_provider;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_taxonomy_choices(): array {
		$tax_choices = array(
			'' => __( 'Select', 'acf-views' ),
		);

		$taxonomies = get_taxonomies( array(), 'objects' );

		foreach ( $taxonomies as $taxonomy ) {
			$tax_choices[ $taxonomy->name ] = $taxonomy->label;
		}

		return $tax_choices;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_term_choices(): array {
		$term_choices = array(
			'' => __( 'Select', 'acf-views' ),
		);

		/**
		 * @var string[] $taxonomy_names
		 */
		$taxonomy_names = get_taxonomies();

		foreach ( $taxonomy_names as $taxonomy_name ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy_name,
					'hide_empty' => false,
				)
			);

			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$full_tax_id                  = Tax_Field_Settings::create_key( $taxonomy_name, $term->term_id );
					$term_choices[ $full_tax_id ] = $term->name;
				}
			}
		}

		return $term_choices;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_value_type_choices(): array {
		return array(
			Tax_Field_Settings::VALUE_TYPE_STATIC  => __( 'Static', 'acf-views' ),
			Tax_Field_Settings::VALUE_TYPE_DYNAMIC => __( 'Dynamic', 'acf-views' ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_dynamic_term_choices(): array {
		return array(
			'$current$'         => __( 'Context term (archive and category pages)', 'acf-views' ),
			'$meta$'            => __( 'Meta field value', 'acf-views' ),
			'$custom-argument$' => __( 'Custom shortcode argument', 'acf-views' ),
		);
	}

	/**
	 * @return array<string,callable(): array<int|string,string|array<string,string>>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Tax_Field_Settings::FIELD_TAXONOMY     =>
				fn() => $this->get_taxonomy_choices(),
			Tax_Field_Settings::FIELD_VALUE_TYPE   =>
				fn() => $this->get_value_type_choices(),
			Tax_Field_Settings::FIELD_TERM         =>
				fn() => $this->get_term_choices(),
			Tax_Field_Settings::FIELD_DYNAMIC_TERM =>
				fn() => self::get_dynamic_term_choices(),
			Tax_Field_Settings::FIELD_META_GROUP   =>
				fn() => $this->choice_provider->get_group_choices( true ),
			Tax_Field_Settings::FIELD_META_FIELD   =>
				fn() => $this->choice_provider->get_field_choices( true ),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Field_Settings_Overrider::bind_field_choices( Tax_Field_Settings::class, $choices_callbacks );
	}
}
