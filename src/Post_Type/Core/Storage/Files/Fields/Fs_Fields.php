<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

abstract class Fs_Fields {
	const DATA_JSON  = 'data.json';
	const STYLE_CSS  = 'style.css';
	const STYLE_SCSS = 'style.scss';
	const SCRIPT_JS  = 'script.js';

	protected Template_Integration_Storage $template_integration_storage;

	public function __construct( Template_Integration_Storage $template_integration_storage ) {
		$this->template_integration_storage = $template_integration_storage;
	}

	/**
	 * Files of the old format, used only if the JSON misses the related field.
	 *
	 * @return string[]
	 */
	public function get_fallback_fs_field_file_names(): array {
		$field_names = $this->get_fallback_field_names();

		return array_keys( $field_names );
	}

	/**
	 * @param array<string,mixed> $fs_field_values
	 * @param array<string,mixed> $data_json
	 */
	public function set_fallback_fs_fields( Cpt_Settings $cpt_settings, array $fs_field_values, array $data_json ): void {
		$fallback_values = $this->get_applicable_fallback_values(
			$cpt_settings,
			$fs_field_values,
			$data_json
		);

		foreach ( $fallback_values as $field_name => $field_value ) {
			// @phpstan-ignore-next-line
			$cpt_settings->{$field_name} = $field_value;
		}
	}

	/**
	 * Files the settings are stored in and loaded from.
	 *
	 * @return string[]
	 */
	public function get_data_file_names(): array {
		$field_files = $this->get_all_engine_field_files();

		$file_names = array_map(
			fn( Field_File $field_file ) => $field_file->get_file_name(),
			$field_files
		);
		$file_names[] = self::DATA_JSON;

		return array_values( array_unique( $file_names ) );
	}

	/**
	 * @return array<string,string>
	 */
	public function get_data_file_values( Cpt_Settings $cpt_settings ): array {
		$data_json_field = array(
			self::DATA_JSON => $this->get_data_json( $cpt_settings ),
		);

		$template_file_extension = $this->get_template_file_extension( $cpt_settings );
		$template_fields         = $this->get_template_fields( $cpt_settings, $template_file_extension );
		$own_field_files         = $this->get_own_field_files();
		$own_fields              = self::read_field_values( $cpt_settings, $own_field_files );

		return array_merge( $data_json_field, $template_fields, $own_fields );
	}

	/**
	 * Files of the empty fields that must not stay on the disk (otherwise the stale file is loaded back).
	 *
	 * @return string[]
	 */
	public function get_empty_fs_field_file_names( Cpt_Settings $cpt_settings ): array {
		$template_file_extension = $this->get_template_file_extension( $cpt_settings );

		return $this->get_empty_template_file_names( $cpt_settings, $template_file_extension );
	}

	/**
	 * The files to load besides data.json: of the item's engine only, plus the old format ones.
	 *
	 * @param array<string,mixed> $data_json
	 *
	 * @return string[]
	 */
	public function get_item_file_names( Cpt_Settings $cpt_settings, array $data_json ): array {
		$json_key        = $cpt_settings::getAcfFieldName( 'template_engine' );
		$template_engine = string( $data_json, $json_key, $cpt_settings->template_engine );
		$file_extension  = $this->get_engine_file_extension( $template_engine );
		$property_names  = $this->get_property_names( $file_extension );
		$fallback_names  = $this->get_fallback_fs_field_file_names();

		return array_merge( array_keys( $property_names ), $fallback_names );
	}

	/**
	 * @param array<string,mixed> $fs_field_values
	 */
	public function set_fs_fields( Cpt_Settings $cpt_settings, array $fs_field_values ): void {
		$file_extension = $this->get_template_file_extension( $cpt_settings );
		$property_names = $this->get_property_names( $file_extension );

		foreach ( $fs_field_values as $field_file => $field_value ) {
			$property_name = $property_names[ $field_file ] ?? '';
			// ignore complex field types.
			$is_simple   = is_string( $field_value ) ||
				is_numeric( $field_value );
			$is_settable = $is_simple &&
				property_exists( $cpt_settings, $property_name );

			if ( $is_settable ) {
				// @phpstan-ignore-next-line
				$cpt_settings->{$property_name} = (string) $field_value;
			}
		}
	}

	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		$this->set_fs_fields( $cpt_settings, array( $field_file => $field_value ) );
	}

	/**
	 * @return array<string,string> file name => field name
	 */
	public function get_fallback_field_names(): array {
		return array();
	}

	/**
	 * @param array<string,mixed> $fs_field_values
	 * @param array<string,mixed> $data_json
	 *
	 * @return array<string,string> field name => value
	 */
	protected function get_applicable_fallback_values( Cpt_Settings $cpt_settings, array $fs_field_values, array $data_json ): array {
		$fallback_field_names = $this->get_fallback_field_names();
		$values               = array();

		foreach ( $fallback_field_names as $field_file => $field_name ) {
			$field_value   = $fs_field_values[ $field_file ] ?? null;
			$json_key      = $cpt_settings::getAcfFieldName( $field_name );
			$is_in_json    = key_exists( $json_key, $data_json );
			$is_applicable = is_string( $field_value ) && ! $is_in_json;

			if ( $is_applicable ) {
				$values[ $field_name ] = $field_value;
			}
		}

		return $values;
	}

	/**
	 * The own files and the template files of every engine.
	 *
	 * @return Field_File[]
	 */
	protected function get_all_engine_field_files(): array {
		$template_integrations = $this->template_integration_storage->get_integrations();
		$field_files           = $this->get_own_field_files();

		foreach ( $template_integrations as $template_integration ) {
			$file_extension       = $template_integration->get_file_extension();
			$template_field_files = $this->get_template_field_files( $file_extension );
			$field_files          = array_merge( $field_files, $template_field_files );
		}

		return $field_files;
	}

	/**
	 * The files of the template, in the engine of the given extension.
	 *
	 * @return Field_File[]
	 */
	protected function get_template_field_files( string $template_file_extension ): array {
		$default_file_name = sprintf( 'default%s', $template_file_extension );
		$custom_file_name  = sprintf( 'custom%s', $template_file_extension );

		return array(
			new Field_File( self::STYLE_CSS, 'css_code' ),
			new Field_File( $default_file_name, 'markup' ),
			new Field_File( $custom_file_name, 'custom_markup' ),
			new Field_File( self::SCRIPT_JS, 'js_code' ),
			new Field_File( self::STYLE_SCSS, 'sass_code', true ),
		);
	}

	/**
	 * The files of one CPT type only.
	 *
	 * @return Field_File[]
	 */
	protected function get_own_field_files(): array {
		return array();
	}

	/**
	 * @return Field_File[]
	 */
	protected function get_field_files( string $template_file_extension ): array {
		$template_field_files = $this->get_template_field_files( $template_file_extension );
		$own_field_files      = $this->get_own_field_files();

		return array_merge( $template_field_files, $own_field_files );
	}

	/**
	 * @return array<string,string> file name => property name
	 */
	protected function get_property_names( string $template_file_extension ): array {
		$field_files    = $this->get_field_files( $template_file_extension );
		$property_names = array();

		foreach ( $field_files as $field_file ) {
			$file_name                    = $field_file->get_file_name();
			$property_names[ $file_name ] = $field_file->get_property_name();
		}

		return $property_names;
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_template_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$field_files = $this->get_template_field_files( $template_file_extension );

		return self::read_field_values( $cpt_settings, $field_files );
	}

	// returns the data.json content, without the defaults and template fields.
	protected function get_data_json( Cpt_Settings $cpt_settings ): string {
		$field_values = $this->get_json_field_values( $cpt_settings );

		// the same flags as in AcfGroup::getJson().
		// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
		$json = json_encode(
			$field_values,
			JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS
		);

		return is_string( $json ) ?
			$json :
			'';
	}

	/**
	 * @return array<string|int,mixed>
	 */
	protected function get_json_field_values( Cpt_Settings $cpt_settings ): array {
		$field_values = $cpt_settings->getFieldValues( '', true );

		// the property names don't depend on the extension.
		$field_files = $this->get_field_files( '' );

		foreach ( $field_files as $field_file ) {
			$property_name = $field_file->get_property_name();
			$json_key      = $cpt_settings::getAcfFieldName( $property_name );

			unset( $field_values[ $json_key ] );
		}

		return $field_values;
	}

	/**
	 * @return string[]
	 */
	protected function get_empty_template_file_names( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		return array();
	}

	protected function get_template_file_extension( Cpt_Settings $cpt_settings ): string {
		return $this->get_engine_file_extension( $cpt_settings->template_engine );
	}

	protected function get_engine_file_extension( string $template_engine ): string {
		$integration = $this->template_integration_storage->resolve_integration( $template_engine );

		return $integration instanceof Template_Integration ?
			$integration->get_file_extension() :
			'';
	}

	/**
	 * @param Field_File[] $field_files
	 *
	 * @return array<string,string>
	 */
	protected static function read_field_values( Cpt_Settings $cpt_settings, array $field_files ): array {
		$values = array();

		foreach ( $field_files as $field_file ) {
			$value = self::read_field_value( $cpt_settings, $field_file );

			if ( is_string( $value ) ) {
				$file_name = $field_file->get_file_name();
				$values[ $file_name ] = $value;
			}
		}

		return $values;
	}

	// null when the settings have no such field, or the optional one is empty.
	protected static function read_field_value( Cpt_Settings $cpt_settings, Field_File $field_file ): ?string {
		$property_name = $field_file->get_property_name();

		if ( property_exists( $cpt_settings, $property_name ) ) {
			// @phpstan-ignore-next-line
			$value      = (string) $cpt_settings->{$property_name};
			$is_skipped = $field_file->is_optional() && 0 === strlen( $value );

			return $is_skipped ?
				null :
				$value;
		}

		return null;
	}
}
