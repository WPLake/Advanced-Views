<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;

defined( 'ABSPATH' ) || exit;

/**
 * A file generated from the settings, which is never loaded back.
 */
interface Derived_File {
	const GENERATED_FOLDER = 'generated';

	public function get_file_name(): string;

	/**
	 * @return string|null null when the settings have no such file
	 */
	public function get_file_content( Cpt_Settings $cpt_settings ): ?string;
}
