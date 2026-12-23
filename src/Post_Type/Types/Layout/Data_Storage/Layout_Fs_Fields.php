<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Fs_Fields;

class Layout_Fs_Fields extends Fs_Fields {
	protected function get_std_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$data_fields     = $this->get_data_fields( $cpt_settings );
		$template_fields = $this->get_template_fields( $cpt_settings, $template_file_extension );

		return array_merge( $data_fields, $template_fields );
	}

	/**
	 * @return string[]
	 */
	protected function get_template_fs_field_names_without_json(): array {
		return array_merge(
			parent::get_template_fs_field_names_without_json(),
			array(
				'php_variables',
			)
		);
	}

	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		parent::set_fs_field( $cpt_settings, $field_file, $field_value );

		if ( ! ( $cpt_settings instanceof Layout_Settings ) ) {
			return;
		}

		switch ( $field_file ) {
			case 'controller.php':
				$cpt_settings->php_variables = $field_value;
				break;
		}
	}

	/**
	 * @return array<string,string> file name => field name
	 */
	public function get_fallback_field_names(): array {
		return array_merge(
			parent::get_fallback_field_names(),
			array(
				'view.php' => 'php_variables',
			)
		);
	}

	/**
	 * @return string[]
	 */
	public function get_fs_field_file_names( bool $is_without_auto_generated = false ): array {
		return array_merge(
			parent::get_fs_field_file_names( $is_without_auto_generated ),
			array(
				'controller.php',
			)
		);
	}

	/**
	 * @return array<string,string>
	 */
	public function get_fs_field_values(
		Cpt_Settings $cpt_settings,
		bool $is_bulk_refresh = false,
		bool $is_skip_auto_generated = false
	): array {
		$fs_fields = parent::get_fs_field_values( $cpt_settings, $is_bulk_refresh, $is_skip_auto_generated );

		if ( $cpt_settings instanceof Layout_Settings ) {
			$fs_fields = array_merge(
				$fs_fields,
				array(
					'controller.php' => $cpt_settings->php_variables,
				)
			);
		}

		return $fs_fields;
	}
}
