<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Provider\Post_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Post_Query;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Selection_Post_Provider implements Post_Provider {
	private Selection_Settings_Storage $settings_storage;
	private Post_Query $post_query;

	public function __construct( Selection_Settings_Storage $settings_storage, Post_Query $post_query ) {
		$this->settings_storage = $settings_storage;
		$this->post_query       = $post_query;
	}

	public function get_posts( string $unique_id, Query_Context $context ): array {
		$unique_id = $this->settings_storage->get_unique_id_from_shortcode_id(
			$unique_id,
			Hard_Post_Selection_Cpt::cpt_name()
		);

		try {
			$selection_settings = $this->settings_storage->get( $unique_id );
		} catch ( Exception $exception ) {
			return array();
		}

		if ( ! $selection_settings->isLoaded() ) {
			return array();
		}

		$result = $this->post_query->query_posts( $selection_settings, $context );

		$post_ids = array_map(
			fn( $post_id ): int => int( $post_id ),
			arr( $result, 'postIds' )
		);

		return array_values( $post_ids );
	}
}
