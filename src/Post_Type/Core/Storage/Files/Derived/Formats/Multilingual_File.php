<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;

defined( 'ABSPATH' ) || exit;

final class Multilingual_File implements Derived_File {
	private Template_Integration_Storage $template_integration_storage;

	public function __construct( Template_Integration_Storage $template_integration_storage ) {
		$this->template_integration_storage = $template_integration_storage;
	}

	public function get_file_name(): string {
		return self::GENERATED_FOLDER . '/multilingual.php';
	}

	public function get_file_content( Cpt_Settings $cpt_settings ): string {
		$file_lines = $this->get_multilingual_file_lines( $cpt_settings );

		$file_header = "<?php\n" .
				"// This file was generated automatically and contains instance labels for easy detection by multilingual tools.\n" .
				'// Note: any changes made to this file will be lost in the next update.' .
				"\n\n";
		$file_body   = join( "\n", $file_lines );

		return $file_header . $file_body;
	}

	/**
	 * @return array<string,string[]>
	 */
	protected function extract_markup_multilingual_strings( Cpt_Settings $cpt_settings ): array {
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
	 * @return array<string,string[]>
	 */
	protected function extract_multilingual_strings( Cpt_Settings $cpt_settings ): array {
		$labels         = $cpt_settings->get_multilingual_strings();
		$markup_strings = $this->extract_markup_multilingual_strings( $cpt_settings );

		$strings = array_merge_recursive( $labels, $markup_strings );

		return self::deduplicate_labels( $strings );
	}

	/**
	 * @return string[]
	 */
	protected function get_multilingual_file_lines( Cpt_Settings $cpt_settings ): array {
		$strings    = $this->extract_multilingual_strings( $cpt_settings );
		$file_lines = array();

		foreach ( $strings as $text_domain => $labels ) {
			foreach ( $labels as $label ) {
				$file_lines[] = self::compose_multilingual_line( $label, $text_domain );
			}
		}

		return $file_lines;
	}

	/**
	 * @param array<string,string[]> $strings
	 *
	 * @return array<string,string[]>
	 */
	protected static function deduplicate_labels( array $strings ): array {
		foreach ( $strings as $domain => $domain_labels ) {
			$strings[ $domain ] = array_unique( $domain_labels );
		}

		return $strings;
	}

	protected static function compose_multilingual_line( string $label, string $text_domain ): string {
		// to avoid breaking the PHP string.
		$label = str_replace(
			"'",
			'&#039;',
			$label
		);
		$label = str_replace(
			'"',
			'&quot;',
			$label
		);

		return sprintf(
			"__('%s', '%s');",
			$label,
			$text_domain
		);
	}
}
