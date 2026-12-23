<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Fs_Fields;

class Post_Selection_Fs_Fields extends Fs_Fields {
	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		parent::set_fs_field( $cpt_settings, $field_file, $field_value );

		$is_query_preview = $cpt_settings instanceof Post_Selection_Settings &&
			'query-preview.php' === $field_file;

		if ( $is_query_preview ) {
			$cpt_settings->query_preview = $field_value;
		}
	}

	/**
	 * @return string[]
	 */
	public function get_fs_field_file_names( bool $is_without_auto_generated = false ): array {
		$parent_file_names = parent::get_fs_field_file_names( $is_without_auto_generated );

		return array_merge(
			$parent_file_names,
			array(
				'query-preview.php',
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	public function get_fs_field_values(
		Cpt_Settings $cpt_settings,
		bool $is_bulk_refresh = false,
		bool $is_skip_auto_generated = false
	): array {
		$fs_field_values = parent::get_fs_field_values(
			$cpt_settings,
			$is_bulk_refresh,
			$is_skip_auto_generated
		);

		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			$fs_field_values = array_merge(
				$fs_field_values,
				array(
					'query-preview.php' => $cpt_settings->query_preview,
				)
			);
		}

		return $fs_field_values;
	}

	/**
	 * @return array<string,string> file name => field name
	 */
	public function get_fallback_field_names(): array {
		$parent_field_names = parent::get_fallback_field_names();

		return array_merge(
			$parent_field_names,
			array(
				'controller.php' => 'extra_query_arguments',
				'card.php'       => 'extra_query_arguments',
			)
		);
	}

	protected function get_std_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$data_fields     = $this->get_data_fields( $cpt_settings );
		$template_fields = $this->get_template_fields( $cpt_settings, $template_file_extension );

		return array_merge( $data_fields, $template_fields );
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
				fn( string $field_value ) => '' !== $field_value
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
			)
		);
	}

	protected static function is_templateless( Cpt_Settings $cpt_settings ): bool {
		return $cpt_settings instanceof Post_Selection_Settings &&
			! $cpt_settings->has_template();
	}
}
