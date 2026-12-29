<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Vendor;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Vendor\Pro_Stub\Pro_Stub_Field;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;

defined( 'ABSPATH' ) || exit;

abstract class Field_Provider_Base extends Loggable_Actor implements Field_Provider {
	/**
	 * @var array<string,Markup_Field>|null
	 */
	private ?array $field_types;

	public function __construct( Logger $logger ) {
		parent::__construct( $logger );

		$this->field_types = null;
	}

	public function get_group_key( string $group_id ): string {
		$source = $this->get_key_source();

		return Item_Settings::create_group_key( $group_id, $source );
	}

	public function get_group_item_types(): array {
		return array();
	}

	/**
	 * @return string[]
	 */
	public function get_supported_field_types(): array {
		$field_types = $this->get_field_type_instances();

		return array_keys( $field_types );
	}

	/**
	 * @return array<string, Field_Meta>
	 */
	public function get_sub_field_choices(): array {
		return array();
	}

	public function get_markup_field_instance( string $field_type ): ?Markup_Field {
		$field_types = $this->get_field_type_instances();
		$instance    = $field_types[ $field_type ] ?? null;

		return $instance instanceof Markup_Field ?
			$instance :
			null;
	}

	/**
	 * @return array<string, array<int,string|int>>
	 */
	public function get_field_key_conditional_rules( bool $is_sub_fields = false ): array {
		$field_key_conditional_rules = array();

		$field_choices = false === $is_sub_fields ?
			$this->get_field_choices() :
			$this->get_sub_field_choices();

		foreach ( $field_choices as $field_key => $field_meta ) {
			$conditional_field_keys = $this->get_conditional_field_keys( $field_meta );

			foreach ( $conditional_field_keys as $conditional_field_key ) {
				$field_key_conditional_rules[ $conditional_field_key ] ??= array();
				$field_key_conditional_rules[ $conditional_field_key ][] = $field_key;
			}
		}

		return $field_key_conditional_rules;
	}

	public function is_empty_value_supported_in_markup( string $field_type ): bool {
		$field_types = $this->get_field_type_instances();
		$field_instance = $field_types[ $field_type ] ?? null;

		if ( $field_instance instanceof Markup_Field ) {
			return $field_instance
				->get_template_provider()
				->is_empty_value_supported_in_markup();
		}

		return false;
	}

	/**
	 * @return string[]
	 */
	public function get_field_front_assets( Field_Settings $field_settings ): array {
		$field_meta     = $field_settings->get_field_meta();
		$field_type     = $field_meta->get_type();
		$field_types = $this->get_field_type_instances();
		$field_instance = $field_types[ $field_type ] ?? null;

		return $field_instance instanceof Markup_Field ?
			$field_instance
				->get_settings_provider()
				->get_front_assets( $field_settings ) :
			array();
	}

	/**
	 * @return string[]
	 */
	public function get_field_types_with_sub_fields(): array {
		$field_types_with_sub_fields = array();

		$field_types = $this->get_field_type_instances();

		foreach ( $field_types as $field_type => $instance ) {
			$is_sub_fields_supported = $instance
				->get_settings_provider()
				->is_sub_fields_supported();

			if ( $is_sub_fields_supported ) {
				$field_types_with_sub_fields[] = $field_type;
			}
		}

		return $field_types_with_sub_fields;
	}

	/**
	 * @param mixed[] $groups_data
	 *
	 * @return array<string, mixed>
	 */
	public function get_export_meta_data( array $groups_data ): array {
		// by default, no special meta is needed (it's vendor specific only, e.g. for Pods).
		return array();
	}

	/**
	 * @return array<string,Markup_Field>
	 */
	abstract protected function get_field_types(): array;

	protected function get_field_key( string $group_id, string $field_id, string $sub_field_id = '' ): string {
		$source = $this->get_key_source();

		return Field_Settings::create_field_key(
			$group_id,
			$field_id,
			$sub_field_id,
			$source
		);
	}

	/**
	 * @return string[]
	 */
	protected function get_conditional_field_keys( Field_Meta $field_meta ): array {
		$is_field_exist  = $field_meta->is_field_exist();
		$field_type      = $field_meta->get_type();
		$field_instance  = $this->get_markup_field_instance( $field_type );
		$is_configurable = $is_field_exist && $field_instance instanceof Markup_Field;

		if ( $is_configurable ) {
			return $this->merge_conditional_field_keys( $field_instance, $field_meta );
		}

		return array();
	}

	/**
	 * Adds the repeatable settings to the field settings.
	 *
	 * @return string[]
	 */
	protected function merge_conditional_field_keys( Markup_Field $field_instance, Field_Meta $field_meta ): array {
		$conditional_field_keys = $field_instance
			->get_settings_provider()
			->get_conditional_fields( $field_meta );
		$repeatable_keys        = $this->get_repeatable_conditional_field_keys( $field_meta );

		if ( is_array( $repeatable_keys ) ) {
			$merged_keys = array_merge( $conditional_field_keys, $repeatable_keys );

			return array_unique( $merged_keys );
		}

		return $conditional_field_keys;
	}

	/**
	 * @return string[]|null
	 */
	protected function get_repeatable_conditional_field_keys( Field_Meta $field_meta ): ?array {
		$self_repeatable_meta = $field_meta->get_self_repeatable_meta();

		if ( $self_repeatable_meta instanceof Field_Meta ) {
			$repeatable_type     = $self_repeatable_meta->get_type();
			$repeatable_instance = $this->get_markup_field_instance( $repeatable_type );

			if ( $repeatable_instance instanceof Markup_Field ) {
				return $repeatable_instance
					->get_settings_provider()
					->get_conditional_fields( $field_meta );
			}
		}

		return null;
	}

	protected function get_key_source(): string {
		$is_without_name = $this->is_without_name_in_keys();

		return $is_without_name ?
			'' :
			$this->get_name();
	}

	// for back compatibility only.
	protected function is_without_name_in_keys(): bool {
		return false;
	}

	/**
	 * @return string[]
	 */
	protected function get_pro_stub_field_types(): array {
		$pro_stub_field_types = array();

		$field_types = $this->get_field_type_instances();

		foreach ( $field_types as $field_type => $instance ) {
			if ( $instance instanceof Pro_Stub_Field ) {
				$pro_stub_field_types[] = $field_type;
			}
		}

		return $pro_stub_field_types;
	}

	/**
	 * @return  array<string,Markup_Field>
	 */
	protected function get_registered_field_types(): array {
		return $this->get_field_type_instances();
	}

	/**
	 * @return array<string,Markup_Field>
	 */
	protected function get_field_type_instances(): array {
		if ( is_null( $this->field_types ) ) {
			$this->field_types = $this->get_field_types();
		}

		return $this->field_types;
	}
}
