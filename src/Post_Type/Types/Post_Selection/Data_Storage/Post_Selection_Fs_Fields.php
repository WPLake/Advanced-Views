<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Fs_Fields;

final class Post_Selection_Fs_Fields extends Fs_Fields {
	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		parent::set_fs_field( $cpt_settings, $field_file, $field_value );

		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			self::set_selection_field( $cpt_settings, $field_file, $field_value );
		}
	}

	/**
	 * @return string[]
	 */
	public function get_data_file_names(): array {
		$parent_file_names = parent::get_data_file_names();

		return array_merge(
			$parent_file_names,
			array(
				'query-preview.php',
				'controller.php',
			)
		);
	}

	/**
	 * @return array<string,string>
	 */
	public function get_data_file_values( Cpt_Settings $cpt_settings ): array {
		$file_values = parent::get_data_file_values( $cpt_settings );

		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			$file_values['query-preview.php'] = $cpt_settings->query_preview;
			$file_values['controller.php']    = $cpt_settings->extra_query_arguments;
		}

		return $file_values;
	}

	/**
	 * A templateless Post Selection writes only the filled template files and deletes the empty ones, so they don't stay.
	 * It's necessary for the safe migration: before 3.9.10 the legacy Selections have no 'has_template' flag yet
	 * (so they look templateless), and their template files must survive any save done by the older migrations.
	 * A templated Selection always writes all the files.
	 *
	 * @return array<string,string>
	 */
	protected function get_template_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$template_fields = parent::get_template_fields( $cpt_settings, $template_file_extension );

		return self::is_templateless( $cpt_settings ) ?
			array_filter(
				$template_fields,
				fn( string $field_value ) => strlen( $field_value ) > 0
			) :
			$template_fields;
	}

	/**
	 * @return string[]
	 */
	protected function get_empty_template_file_names( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		if ( self::is_templateless( $cpt_settings ) ) {
			return $this->get_unfilled_template_file_names( $cpt_settings, $template_file_extension );
		}

		return array();
	}

	/**
	 * @return string[]
	 */
	protected function get_unfilled_template_file_names( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$all_fields    = parent::get_template_fields( $cpt_settings, $template_file_extension );
		$filled_fields = $this->get_template_fields( $cpt_settings, $template_file_extension );
		$empty_fields  = array_diff_key( $all_fields, $filled_fields );

		return array_keys( $empty_fields );
	}

	/**
	 * @return string[]
	 */
	protected function get_template_fs_field_names_without_json(): array {
		$parent_field_names = parent::get_template_fs_field_names_without_json();

		return array_merge(
			$parent_field_names,
			array(
				'query_preview',
				'extra_query_arguments',
			)
		);
	}

	protected static function set_selection_field(
		Post_Selection_Settings $selection_settings,
		string $field_file,
		string $field_value
	): void {
		switch ( $field_file ) {
			case 'query-preview.php':
				$selection_settings->query_preview = $field_value;
				break;
			case 'controller.php':
				$selection_settings->extra_query_arguments = $field_value;
				break;
		}
	}

	protected static function is_templateless( Cpt_Settings $cpt_settings ): bool {
		$is_templateless = $cpt_settings instanceof Post_Selection_Settings &&
			! $cpt_settings->has_template();

		return $is_templateless;
	}
}
