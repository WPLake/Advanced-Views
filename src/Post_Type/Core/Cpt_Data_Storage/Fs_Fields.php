<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;

defined( 'ABSPATH' ) || exit;

abstract class Fs_Fields {
	const DATA_JSON        = 'data.json';
	const STYLE_CSS        = 'style.css';
	const STYLE_SCSS       = 'style.scss';
	const SCRIPT_JS        = 'script.js';
	const MULTILINGUAL_PHP = 'multilingual.php';
	const LINKS_MD         = 'links.md';

	protected Template_Integration_Storage $template_integration_storage;

	public function __construct( Template_Integration_Storage $template_integration_storage ) {
		$this->template_integration_storage = $template_integration_storage;
	}

	/**
	 * @return array<string,string[]>
	 */
	public function extract_markup_multilingual_strings( Cpt_Settings $cpt_settings ): array {
		$integration   = $this->template_integration_storage->resolve_integration( $cpt_settings->template_engine );
		$custom_markup = trim( $cpt_settings->custom_markup );

		$is_filled      = strlen( $custom_markup ) > 0;
		$is_extractable = $is_filled &&
			$integration instanceof Template_Integration;

		if ( $is_extractable ) {
			return $integration->extract_multilingual_strings( $custom_markup );
		}

		return array();
	}

	/**
	 * Files of the old format, used only if the JSON misses the related field and no earlier source filled it.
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
		$fallback_field_names = $this->get_fallback_field_names();

		foreach ( $fallback_field_names as $field_file => $field_name ) {
			$field_value   = $fs_field_values[ $field_file ] ?? null;
			$json_key      = $cpt_settings::getAcfFieldName( $field_name );
			// the map order is the priority: the field may be already filled by the current files or an earlier fallback.
			// @phpstan-ignore-next-line
			$is_empty      = '' === $cpt_settings->{$field_name};
			$is_applicable = is_string( $field_value ) && $is_empty && ! key_exists( $json_key, $data_json );

			if ( $is_applicable ) {
				// @phpstan-ignore-next-line
				$cpt_settings->{$field_name} = $field_value;
			}
		}
	}

	/**
	 * @return string[]
	 */
	public function get_fs_field_file_names( bool $is_without_auto_generated = false ): array {
		$static_file_names   = array(
			self::STYLE_CSS,
			self::STYLE_SCSS,
			self::DATA_JSON,
		);
		$template_file_names = $this->get_integration_template_file_names();

		$file_names = array_merge( $static_file_names, $template_file_names );

		if ( ! $is_without_auto_generated ) {
			$file_names = array_merge(
				$file_names,
				array(
					self::MULTILINGUAL_PHP,
					self::LINKS_MD,
				)
			);
		}

		return $file_names;
	}

	/**
	 * @return array<string, string>
	 */
	public function get_fs_field_values(
		Cpt_Settings $cpt_settings,
		bool $is_bulk_refresh = false,
		bool $is_skip_auto_generated = false
	): array {
		// only links.md is needed for bulk refresh.
		if ( $is_bulk_refresh ) {
			return array(
				self::LINKS_MD => self::get_links_md_content( $cpt_settings ),
			);
		}

		$auto_generated = array(
			self::MULTILINGUAL_PHP => $this->get_multilingual_strings_file_content( $cpt_settings ),
			self::LINKS_MD         => self::get_links_md_content( $cpt_settings ),
		);

		$template_file_extension = $this->get_template_file_extension( $cpt_settings );
		$std_fields              = $this->get_std_fields( $cpt_settings, $template_file_extension );

		return false === $is_skip_auto_generated ?
			array_merge( $auto_generated, $std_fields ) :
			$std_fields;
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
	 * @param array<string,mixed> $fs_field_values
	 */
	public function set_fs_fields( Cpt_Settings $cpt_settings, array $fs_field_values ): void {
		foreach ( $fs_field_values as $field_file => $field_value ) {
			// ignore complex field types.
			$is_simple = is_string( $field_value ) ||
				is_numeric( $field_value );

			if ( $is_simple ) {
				$this->set_fs_field(
					$cpt_settings,
					$field_file,
					(string) $field_value
				);
			}
		}
	}

	public function set_fs_field( Cpt_Settings $cpt_settings, string $field_file, string $field_value ): void {
		$integration = $this->template_integration_storage->resolve_integration( $cpt_settings->template_engine );

		$file_extension    = $integration instanceof Template_Integration ?
			$integration->get_file_extension() :
			null;
		$is_template_field = fn( string $test_name ) => is_string( $file_extension ) &&
				sprintf( '%s%s', $test_name, $file_extension ) === $field_file;

		if ( $is_template_field( 'default' ) ) {
			$cpt_settings->markup = $field_value;
		}

		if ( $is_template_field( 'custom' ) ) {
			$cpt_settings->custom_markup = $field_value;
		}

		switch ( $field_file ) {
			case self::STYLE_CSS:
				$cpt_settings->css_code = $field_value;
				break;
			case self::STYLE_SCSS:
				$cpt_settings->sass_code = $field_value;
				break;
		}
	}

	/**
	 * @return array<string,string> file name => field name, the order is the priority
	 */
	public function get_fallback_field_names(): array {
		return array(
			self::SCRIPT_JS => 'js_code',
		);
	}

	/**
	 * @return string[]
	 */
	protected function get_template_fs_field_names_without_json(): array {
		return array(
			'markup',
			'custom_markup',
			'css_code',
			'sass_code',
		);
	}

	/**
	 * @return array<string,string>
	 */
	abstract protected function get_std_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array;

	/**
	 * @return array<string,string>
	 */
	protected function get_data_fields( Cpt_Settings $cpt_settings ): array {
		return array(
			self::DATA_JSON => $this->get_data_json( $cpt_settings ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_template_fields( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		$default_file_name = sprintf( 'default%s', $template_file_extension );
		$custom_file_name  = sprintf( 'custom%s', $template_file_extension );

		$template_fields = array(
			self::STYLE_CSS    => $cpt_settings->css_code,
			$default_file_name => $cpt_settings->markup,
			$custom_file_name  => $cpt_settings->custom_markup,
		);

		$is_with_sass = strlen( $cpt_settings->sass_code ) > 0;

		if ( $is_with_sass ) {
			$template_fields[ self::STYLE_SCSS ] = $cpt_settings->sass_code;
		}

		return $template_fields;
	}

	// returns the data.json content, without the defaults and template fields.
	protected function get_data_json( Cpt_Settings $cpt_settings ): string {
		$template_fs_field_names = $this->get_template_fs_field_names_without_json();

		$tmp = array();

		foreach ( $template_fs_field_names as $template_fs_field_name ) {
			// @phpstan-ignore-next-line
			$tmp[ $template_fs_field_name ] = $cpt_settings->{$template_fs_field_name};
			// @phpstan-ignore-next-line
			$cpt_settings->{$template_fs_field_name} = '';
		}

		// skip defaults, we don't need to store them.
		$data_json = $cpt_settings->getJson( true );

		foreach ( $template_fs_field_names as $template_fs_field_name ) {
			// @phpstan-ignore-next-line
			$cpt_settings->{$template_fs_field_name} = $tmp[ $template_fs_field_name ];
		}

		return $data_json;
	}

	/**
	 * @return array<string,string[]>
	 */
	protected function extract_multilingual_strings( Cpt_Settings $cpt_settings ): array {
		$labels         = $cpt_settings->get_multilingual_strings();
		$markup_strings = $this->extract_markup_multilingual_strings( $cpt_settings );

		$strings = array_merge_recursive( $labels, $markup_strings );

		foreach ( $strings as $domain => $domain_labels ) {
			$strings[ $domain ] = array_unique( $domain_labels );
		}

		return $strings;
	}

	/**
	 * @return string[]
	 */
	protected function get_integration_template_file_names(): array {
		$template_integrations = $this->template_integration_storage->get_integrations();
		$file_names            = array();

		foreach ( $template_integrations as $template_integration ) {
			$file_extension = $template_integration->get_file_extension();

			$file_names[] = sprintf( 'default%s', $file_extension );
			$file_names[] = sprintf( 'custom%s', $file_extension );
		}

		return $file_names;
	}

	/**
	 * @return string[]
	 */
	protected function get_multilingual_file_lines( Cpt_Settings $cpt_settings ): array {
		$strings    = $this->extract_multilingual_strings( $cpt_settings );
		$file_lines = array();

		foreach ( $strings as $text_domain => $labels ) {
			foreach ( $labels as $label ) {
				// to avoid breaking the PHP string.
				$label = str_replace( "'", '&#039;', $label );
				$label = str_replace( '"', '&quot;', $label );

				$file_lines[] = sprintf(
					"__('%s', '%s');",
					$label,
					$text_domain
				);
			}
		}

		return $file_lines;
	}

	protected function get_multilingual_strings_file_content( Cpt_Settings $cpt_settings ): string {
		$file_lines = $this->get_multilingual_file_lines( $cpt_settings );

		$file_header = "<?php\n" .
				"// This file was generated automatically and contains instance labels for easy detection by multilingual tools.\n" .
				'// Note: any changes made to this file will be lost in the next update.' .
				"\n\n";
		$file_body   = join( "\n", $file_lines );

		return $file_header . $file_body;
	}

	/**
	 * @return string[]
	 */
	protected function get_empty_template_file_names( Cpt_Settings $cpt_settings, string $template_file_extension ): array {
		return array();
	}

	protected function get_template_file_extension( Cpt_Settings $cpt_settings ): string {
		$integration = $this->template_integration_storage->resolve_integration( $cpt_settings->template_engine );

		return $integration instanceof Template_Integration ?
			$integration->get_file_extension() :
			'';
	}

	protected static function get_links_md_content( Cpt_Settings $cpt_settings ): string {
		$edit_link = $cpt_settings->get_edit_post_link( 'redirect' );

		return sprintf(
			'[Edit "%s" in WordPress](%s)',
			$cpt_settings->title,
			$edit_link
		);
	}
}
