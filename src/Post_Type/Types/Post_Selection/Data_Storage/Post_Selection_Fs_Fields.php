<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Fs_Fields;

class Post_Selection_Fs_Fields extends Fs_Fields {
	protected function get_std_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$data_fields     = $this->get_data_fields( $cpt_settings );
		$template_fields = $this->get_template_fields( $cpt_settings, $template_file_extension );

		return array_merge( $data_fields, $template_fields );
	}

	/**
	 * A Post Selection is query-only now, so the template files are written only when they have content
	 * (the legacy templated Selections), never as empty files.
	 *
	 * @return array<string,string>
	 */
	protected function get_template_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$template_fields = parent::get_template_fields( $cpt_settings, $template_file_extension );

		return array_filter(
			$template_fields,
			fn( string $field_value ) => '' !== $field_value
		);
	}

	/**
	 * @return string[]
	 */
	protected function get_empty_template_file_names( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$template_fields = parent::get_template_fields( $cpt_settings, $template_file_extension );
		$empty_fields    = array_diff_key( $template_fields, $this->get_template_fields( $cpt_settings, $template_file_extension ) );

		return array_keys( $empty_fields );
	}

	/**
	 * @return string[]
	 */
	protected function get_template_fs_field_names_without_json(): array {
		return array_merge(
			parent::get_template_fs_field_names_without_json(),
			array(
				'query_preview',
			)
		);
	}

	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		parent::set_fs_field( $cpt_settings, $field_file, $field_value );

		if ( ! ( $cpt_settings instanceof Post_Selection_Settings ) ) {
			return;
		}

		switch ( $field_file ) {
			case 'query-preview.php':
				$cpt_settings->query_preview = $field_value;
				break;
		}
	}

	/**
	 * @return string[]
	 */
	public function get_fs_field_file_names( bool $is_without_auto_generated = false ): array {
		return array_merge(
			parent::get_fs_field_file_names( $is_without_auto_generated ),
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
		$fs_field_values = parent::get_fs_field_values( $cpt_settings, $is_bulk_refresh, $is_skip_auto_generated );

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
		return array_merge(
			parent::get_fallback_field_names(),
			array(
				'controller.php' => 'extra_query_arguments',
			)
		);
	}
}
