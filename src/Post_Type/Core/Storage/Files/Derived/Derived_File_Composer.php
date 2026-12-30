<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Multilingual_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Links_File;

defined( 'ABSPATH' ) || exit;

/**
 * Composes the files generated from the settings, which are never loaded back.
 */
class Derived_File_Composer {
	private Multilingual_File $multilingual_file;
	private Links_File $links_file;

	public function __construct( Multilingual_File $multilingual_file, Links_File $links_file ) {
		$this->multilingual_file = $multilingual_file;
		$this->links_file        = $links_file;
	}

	/**
	 * @return array<string,string>
	 */
	public function get_derived_file_values( Cpt_Settings $cpt_settings ): array {
		$derived_files = $this->get_derived_files();
		$file_values   = array();

		foreach ( $derived_files as $derived_file ) {
			$content = $derived_file->get_file_content( $cpt_settings );

			if ( null !== $content ) {
				$file_name = $derived_file->get_file_name();
				$file_values[ $file_name ] = $content;
			}
		}

		return $file_values;
	}

	/**
	 * @return Derived_File[]
	 */
	protected function get_derived_files(): array {
		return array(
			$this->multilingual_file,
			$this->links_file,
		);
	}
}
