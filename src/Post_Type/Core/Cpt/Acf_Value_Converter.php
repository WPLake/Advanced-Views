<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Converts the field values between the ACF form format and the settings one.
 */
final class Acf_Value_Converter {
	private Instance_Factory $instance_factory;
	private Template_Integration_Storage $template_integration_storage;

	public function __construct( Instance_Factory $instance_factory, Template_Integration_Storage $template_integration_storage ) {
		$this->instance_factory             = $instance_factory;
		$this->template_integration_storage = $template_integration_storage;
	}

	/**
	 * @param array<string|int,mixed> $field_values
	 * @param array<string,mixed> $field
	 * @param mixed $value
	 *
	 * @return array<string|int,mixed> the field values with the submitted one
	 */
	public function add_submitted_value( Cpt_Settings $cpt_settings, array $field_values, array $field, $value ): array {
		$field_name = self::get_submitted_field_name( $field );
		$value      = self::convert_submitted_repeater( $cpt_settings, $field_name, $value );

		// the difference that this code is called in different hooks, which require different approach.
		return Plugin::is_wordpress_com_hosting() ?
			self::add_clone_value( $cpt_settings, $field_values, $field_name, $value ) :
			self::add_clone_sub_value( $cpt_settings, $field_values, $field_name, $value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	public function convert_stored_value( Cpt_Settings $instance_data, string $field_name, $value ) {
		$value = self::convert_stored_repeater( $instance_data, $field_name, $value );
		$value = self::convert_stored_clone( $instance_data, $field_name, $value );

		return $this->mock_template_value( $instance_data, $field_name, $value );
	}

	/**
	 * @param array<string,mixed> $field_values
	 *
	 * @return array<string,mixed>
	 */
	public function unmock_template_values( Cpt_Settings $cpt_settings, array $field_values ): array {
		$template_fields = $this->instance_factory->get_template_fields( $cpt_settings );

		foreach ( $template_fields as $field_name => $template_engine ) {
			$template_integration = $this->template_integration_storage->resolve_integration( $template_engine );

			// mocking avoids issues with security plugins, like Wordfence.
			if ( $template_integration instanceof Template_Integration ) {
				$value = string( $field_values, $field_name );
				$value = $template_integration->unmock_provocative_symbols( $value );
				$field_values[ $field_name ] = $value;
			}
		}

		return $field_values;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected function mock_template_value( Cpt_Settings $instance_data, string $field_name, $value ) {
		$template_engine      = $this->instance_factory->resolve_template_field_engine( $field_name, $instance_data );
		$template_integration = $this->template_integration_storage->resolve_integration( $template_engine );

		// to avoid issues with security plugins, like WordFence.
		if ( $template_integration instanceof Template_Integration ) {
			$string_value = string( $value );

			return $template_integration->mock_provocative_symbols( $string_value );
		}

		return $value;
	}

	/**
	 * @param array<string,mixed> $field
	 */
	protected static function get_submitted_field_name( array $field ): string {
		$name    = $field['name'] ?? null;
		$is_name = is_string( $name ) || is_numeric( $name );

		return $is_name ?
			(string) $name :
			'';
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected static function convert_stored_repeater( Cpt_Settings $instance_data, string $field_name, $value ) {
		$repeater_field_names = $instance_data->getRepeaterFieldNames();
		$is_listed            = in_array( $field_name, $repeater_field_names, true );

		// convert repeater format. don't check simply 'is_array(value)' as not every array is a repeater
		// also check to make sure it's array (can be empty string).
		$is_repeater = $is_listed && is_array( $value );

		return $is_repeater ?
			Group::convertRepeaterFieldValues( $field_name, $value, false ) :
			$value;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected static function convert_stored_clone( Cpt_Settings $instance_data, string $field_name, $value ) {
		$clone_field_names = $instance_data->getCloneFieldNames();

		foreach ( $clone_field_names as $clone_field_name ) {
			$clone_prefix    = sprintf( '%s_', $clone_field_name );
			$prefix_position = strpos( $field_name, $clone_prefix );

			if ( 0 === $prefix_position ) {
				// can be string field.
				if ( is_array( $value ) ) {
					$prefix_length = strlen( $clone_prefix );
					$sub_name      = substr( $field_name, $prefix_length );

					// @phpstan-ignore-next-line
					return Group::convertCloneField( $sub_name, $value, false );
				}

				return $value;
			}
		}

		return $value;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected static function convert_submitted_repeater( Cpt_Settings $cpt_settings, string $field_name, $value ) {
		$repeater_field_names = $cpt_settings->getRepeaterFieldNames();
		$is_listed            = in_array( $field_name, $repeater_field_names, true );

		// convert repeater format. don't check simply 'is_array(value)' as not every array is a repeater
		// also check to make sure it's array (can be empty string).
		$is_repeater = $is_listed && is_array( $value );

		return $is_repeater ?
			Group::convertRepeaterFieldValues( $field_name, $value ) :
			$value;
	}

	/**
	 * Converts the clone format.
	 *
	 * @param array<string|int,mixed> $field_values
	 * @param mixed $value
	 *
	 * @return array<string|int,mixed> the field values with the submitted one
	 */
	protected static function add_clone_value( Cpt_Settings $cpt_settings, array $field_values, string $field_name, $value ): array {
		$clone_field_names = $cpt_settings->getCloneFieldNames();
		$is_listed         = in_array( $field_name, $clone_field_names, true );

		// also check to make sure it's array (can be empty string).
		$is_clone = $is_listed && is_array( $value );

		if ( $is_clone ) {
			// @phpstan-ignore-next-line
			$new_value    = Group::convertCloneField( $field_name, $value );
			$field_values = array_merge( $field_values, $new_value );

			return $field_values;
		}

		$field_values[ $field_name ] = $value;

		return $field_values;
	}

	/**
	 * Converts the clone sub-fields: in the 'acf/validate_value' filter which is in use, they're presented as separate
	 * fields, unlike the grouped array presentation in case of the 'acf/pre_update_value' filter.
	 *
	 * @param array<string|int,mixed> $field_values
	 * @param mixed $value
	 *
	 * @return array<string|int,mixed> the field values with the submitted one
	 */
	protected static function add_clone_sub_value( Cpt_Settings $cpt_settings, array $field_values, string $field_name, $value ): array {
		$clone_field_names = $cpt_settings->getCloneFieldNames();

		foreach ( $clone_field_names as $clone_field_name ) {
			$clone_prefix    = sprintf( '%s_', $clone_field_name );
			$prefix_position = strpos( $field_name, $clone_prefix );

			if ( 0 === $prefix_position ) {
				// Tax_Filter_Data.php and Meta_Filter_Data.php besides repeaters also have the 'relation' field,
				// which shouldn't be converted.
				if ( is_array( $value ) ) {
					$sub_values = array( $field_name => $value );
					// pass as an array as the second argument, as we use the 'acf/validate_value' filter.
					$new_value    = Group::convertCloneField( $clone_field_name, $sub_values );
					$field_values = array_merge( $field_values, $new_value );

					return $field_values;
				}

				$field_values[ $clone_field_name ] = $value;
			}
		}

		$field_values[ $field_name ] = $value;

		return $field_values;
	}
}
