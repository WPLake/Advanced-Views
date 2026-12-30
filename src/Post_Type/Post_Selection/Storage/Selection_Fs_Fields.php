<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Field_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;

final class Selection_Fs_Fields extends Fs_Fields {
	/**
	 * @return Field_File[]
	 */
	protected function get_own_field_files(): array {
		return array( new Field_File( 'controller.php', 'extra_query_arguments' ) );
	}

	/**
	 * @return array<string|int,mixed>
	 */
	protected function get_json_field_values( Cpt_Settings $cpt_settings ): array {
		$field_values = parent::get_json_field_values( $cpt_settings );
		$preview_key  = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_QUERY_PREVIEW );

		// composed on the fly, while the items saved by the older versions still hold a value.
		unset( $field_values[ $preview_key ] );

		return $field_values;
	}

	/**
	 * A templateless Selection writes only the filled template files (a templated one writes all). Don't drop the filled:
	 * legacy (< 3.9.10) Selections look templateless, and their templates must survive the older migrations' saves.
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

	protected static function is_templateless( Cpt_Settings $cpt_settings ): bool {
		$is_templateless = $cpt_settings instanceof Post_Selection_Settings &&
			! $cpt_settings->has_template();

		return $is_templateless;
	}
}
