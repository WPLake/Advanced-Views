<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Choice;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;

/**
 * The editor's select choices (groups and fields of the loaded vendors) and the rules showing the related settings.
 */
final class Field_Choice_Provider {
	protected Field_Provider_Cluster $provider_cluster;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster = $provider_cluster;
	}

	/**
	 * @return string[]
	 */
	public static function get_all_conditional_fields(): array {
		return array(
			Field_Settings::FIELD_LINK_LABEL,
			Field_Settings::FIELD_IS_LINK_TARGET_BLANK,
			Field_Settings::FIELD_ACF_VIEW_ID,
			Field_Settings::FIELD_SLIDER_TYPE,
			Field_Settings::FIELD_MAP_MARKER_ICON,
			Field_Settings::FIELD_MAP_MARKER_ICON_TITLE,
			Field_Settings::FIELD_MAP_ADDRESS_FORMAT,
			Field_Settings::FIELD_IS_MAP_WITH_ADDRESS,
			Field_Settings::FIELD_IS_MAP_WITHOUT_GOOGLE_MAP,
			Field_Settings::FIELD_IMAGE_SIZE,
			Field_Settings::FIELD_LIGHTBOX_TYPE,
			Field_Settings::FIELD_GALLERY_WITH_LIGHT_BOX,
			Field_Settings::FIELD_GALLERY_TYPE,
			Field_Settings::FIELD_OPTIONS_DELIMITER,
			Field_Settings::FIELD_TAXONOMY,
		);
	}

	/**
	 * @return array<string, string|array<string, string>> the vendor label => group choices (an ACF optgroup)
	 */
	public function get_group_choices( bool $is_only_meta_vendors = false ): array {
		$choices = array(
			'' => __( 'Select', 'acf-views' ),
		);

		$vendors = $this->get_vendors( $is_only_meta_vendors );

		foreach ( $vendors as $data_vendor ) {
			$vendor_choices = $data_vendor->get_group_choices();
			$choices_count  = count( $vendor_choices );

			// an empty optgroup would show a lonely label.
			if ( $choices_count > 0 ) {
				$vendor_label = $data_vendor->get_label();

				$choices[ $vendor_label ] = $vendor_choices;
			}
		}

		return $choices;
	}

	/**
	 * @return array<string, string[]> group key => item types
	 */
	public function get_group_item_types(): array {
		$group_item_types = array();
		$providers        = $this->provider_cluster->get_provider_cluster();

		foreach ( $providers as $data_vendor ) {
			$vendor_item_types = $data_vendor->get_group_item_types();
			$group_item_types  = array_merge( $group_item_types, $vendor_item_types );
		}

		return $group_item_types;
	}

	/**
	 * @return array<string,string>
	 */
	public function get_field_choices(
		bool $is_only_meta_vendors = false,
		bool $is_only_types_with_sub_fields = false,
		bool $is_field_name_as_label = false
	): array {
		return $is_only_types_with_sub_fields ?
			$this->get_parent_field_choices( $is_only_meta_vendors, $is_field_name_as_label ) :
			$this->get_every_field_choices( $is_only_meta_vendors, $is_field_name_as_label );
	}

	/**
	 * @return array<string,string>
	 */
	public function get_sub_field_choices( bool $is_only_meta_vendors = false, bool $is_field_name_as_label = false ): array {
		$choices = array(
			'' => __( 'Select', 'acf-views' ),
		);

		$vendors = $this->get_vendors( $is_only_meta_vendors );

		foreach ( $vendors as $data_vendor ) {
			$vendor_choices = $data_vendor->get_sub_field_choices();
			$label_choices  = self::get_label_choices( $vendor_choices, $is_field_name_as_label );
			$choices        = array_merge( $choices, $label_choices );
		}

		return $choices;
	}

	/**
	 * @return array<string, array<int,string|int>>
	 */
	public function get_field_key_conditional_rules( bool $is_sub_fields = false ): array {
		$field_key_conditions = array();
		$providers            = $this->provider_cluster->get_provider_cluster();

		foreach ( $providers as $data_vendor ) {
			$vendor_field_key_conditional_rules = $data_vendor->get_field_key_conditional_rules( $is_sub_fields );

			foreach ( $vendor_field_key_conditional_rules as $vendor_field => $vendor_field_conditions ) {
				$field_key_conditions[ $vendor_field ] ??= array();
				$field_key_conditions[ $vendor_field ]   = array_merge(
					$field_key_conditions[ $vendor_field ],
					$vendor_field_conditions
				);
			}
		}

		return $field_key_conditions;
	}

	/**
	 * @return array<string, Field_Provider>
	 */
	protected function get_vendors( bool $is_only_meta_vendors ): array {
		$providers = $this->provider_cluster->get_provider_cluster();

		return $is_only_meta_vendors ?
			array_filter(
				$providers,
				fn( Field_Provider $vendor ): bool => $vendor->is_meta_vendor()
			) :
			$providers;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_every_field_choices( bool $is_only_meta_vendors, bool $is_field_name_as_label ): array {
		$choices = array(
			'' => __( 'Select', 'acf-views' ),
		);
		$vendors = $this->get_vendors( $is_only_meta_vendors );

		foreach ( $vendors as $data_vendor ) {
			$vendor_choices = $data_vendor->get_field_choices();
			$label_choices  = self::get_label_choices( $vendor_choices, $is_field_name_as_label );
			$choices        = array_merge( $choices, $label_choices );
		}

		return $choices;
	}

	/**
	 * @return array<string,string> only the fields that have sub-fields
	 */
	protected function get_parent_field_choices( bool $is_only_meta_vendors, bool $is_field_name_as_label ): array {
		$choices = array();
		$vendors = $this->get_vendors( $is_only_meta_vendors );

		foreach ( $vendors as $data_vendor ) {
			$field_types = $data_vendor->get_field_types_with_sub_fields();
			$types_count = count( $field_types );

			// no types means no filter, so the vendor without such types is skipped.
			if ( $types_count > 0 ) {
				$vendor_choices = $data_vendor->get_field_choices( $field_types );
				$label_choices  = self::get_label_choices( $vendor_choices, $is_field_name_as_label );
				$choices        = array_merge( $choices, $label_choices );
			}
		}

		return $choices;
	}

	/**
	 * @param array<string,Field_Meta> $choices
	 *
	 * @return array<string,string>
	 */
	protected static function get_label_choices( array $choices, bool $is_identifier ): array {
		$label_choices = array();

		foreach ( $choices as $key => $field_meta ) {
			$label_choices[ $key ] = $is_identifier ?
				$field_meta->get_identifier() :
				self::get_choice_label( $field_meta );
		}

		return $label_choices;
	}

	protected static function get_choice_label( Field_Meta $field_meta ): string {
		$type_label = self::resolve_type_label( $field_meta );
		$label      = $field_meta->get_label();
		$is_typed   = strlen( $type_label ) > 0;

		if ( $is_typed ) {
			$label = sprintf( '%s (%s)', $label, $type_label );
		}

		if ( $field_meta->is_pro_only() ) {
			return self::compose_pro_only_label( $label );
		}

		return $label;
	}

	/**
	 * The type is shown only for the vendor-native types (built-in fields like Woo's or WP's have internal ones).
	 */
	protected static function resolve_type_label( Field_Meta $field_meta ): string {
		// repeatable fields are 'group' in the meta, while the original is kept in the self-repeatable one.
		$self_repeatable_meta = $field_meta->get_self_repeatable_meta();
		$type_meta            = $self_repeatable_meta ?? $field_meta;
		$type                 = $type_meta->is_native_type() ?
			$type_meta->get_type() :
			'';
		$is_filled            = strlen( $type ) > 0;

		$is_repeatable = $is_filled && $self_repeatable_meta instanceof Field_Meta;

		if ( $is_repeatable ) {
			return self::compose_repeatable_label( $type );
		}

		return $type;
	}

	protected static function compose_pro_only_label( string $label ): string {
		$pro_only_label = __( '[PRO only]', 'acf-views' );
		$parts          = array(
			$label,
			$pro_only_label,
		);

		return join( ' ', $parts );
	}

	protected static function compose_repeatable_label( string $type ): string {
		$repeatable_label = __( 'repeatable', 'acf-views' );
		$labeled_parts    = array(
			$repeatable_label,
			$type,
		);

		return join( ' ', $labeled_parts );
	}
}
