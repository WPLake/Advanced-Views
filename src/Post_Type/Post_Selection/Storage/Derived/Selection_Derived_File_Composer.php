<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Derived;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Links_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Multilingual_File;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;

final class Selection_Derived_File_Composer extends Derived_File_Composer {
	private Multilingual_File $multilingual_file;
	private Query_Preview_File $query_preview_file;

	public function __construct(
		Multilingual_File $multilingual_file,
		Links_File $links_file,
		Query_Preview_File $query_preview_file
	) {
		parent::__construct( $multilingual_file, $links_file );

		$this->multilingual_file  = $multilingual_file;
		$this->query_preview_file = $query_preview_file;
	}

	/**
	 * @return array<string,string>
	 */
	public function get_derived_file_values( Cpt_Settings $cpt_settings ): array {
		$file_values     = parent::get_derived_file_values( $cpt_settings );
		$is_templateless = $cpt_settings instanceof Post_Selection_Settings &&
			! $cpt_settings->has_template();

		// without a template, there is nothing to translate.
		if ( $is_templateless ) {
			$multilingual_file_name = $this->multilingual_file->get_file_name();

			unset( $file_values[ $multilingual_file_name ] );
		}

		return $file_values;
	}

	/**
	 * @return Derived_File[]
	 */
	protected function get_derived_files(): array {
		$derived_files   = parent::get_derived_files();
		$derived_files[] = $this->query_preview_file;

		return $derived_files;
	}
}
