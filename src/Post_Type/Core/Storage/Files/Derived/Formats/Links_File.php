<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File;

defined( 'ABSPATH' ) || exit;

/**
 * The only environment sensitive file: it holds the site URL.
 */
final class Links_File implements Derived_File {
	public function get_file_name(): string {
		return self::GENERATED_FOLDER . '/links.md';
	}

	public function get_file_content( Cpt_Settings $cpt_settings ): string {
		$edit_link = $cpt_settings->get_edit_post_link( 'redirect' );

		return sprintf(
			'[Edit "%s" in WordPress](%s)',
			$cpt_settings->title,
			$edit_link
		);
	}
}
