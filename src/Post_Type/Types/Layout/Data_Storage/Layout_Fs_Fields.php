<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Fs_Fields;

class Layout_Fs_Fields extends Fs_Fields {
	/**
	 * @return string[]
	 */
	protected function get_template_fs_field_names_without_json(): array {
		$parent_field_names = parent::get_template_fs_field_names_without_json();

		return array_merge(
			$parent_field_names,
			array(
				'php_variables',
			)
		);
	}

	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		parent::set_fs_field( $cpt_settings, $field_file, $field_value );

		$is_controller_file = $cpt_settings instanceof Layout_Settings &&
			'controller.php' === $field_file;

		if ( $is_controller_file ) {
			$cpt_settings->php_variables = $field_value;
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
				'controller.php',
			)
		);
	}

	/**
	 * @return array<string,string>
	 */
	public function get_data_file_values( Cpt_Settings $cpt_settings ): array {
		$file_values = parent::get_data_file_values( $cpt_settings );

		if ( $cpt_settings instanceof Layout_Settings ) {
			$file_values['controller.php'] = $cpt_settings->php_variables;
		}

		return $file_values;
	}
}
