<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Derived;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Query_Preview_Composer;

final class Query_Preview_File implements Derived_File {
	private Query_Preview_Composer $query_preview_composer;

	public function __construct( Query_Preview_Composer $query_preview_composer ) {
		$this->query_preview_composer = $query_preview_composer;
	}

	public function get_file_name(): string {
		return self::GENERATED_FOLDER . '/query-preview.php';
	}

	public function get_file_content( Cpt_Settings $cpt_settings ): ?string {
		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			return $this->query_preview_composer->compose_generic_preview( $cpt_settings );
		}

		return null;
	}
}
