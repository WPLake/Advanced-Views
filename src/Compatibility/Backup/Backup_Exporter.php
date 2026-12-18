<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;
use WP_Post;
use WP_Query;

/**
 * Every method takes slugs: null means all, an empty array means none.
 */
final class Backup_Exporter {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
	}

	/**
	 * @param string[]|null $layout_slugs
	 * @param string[]|null $selection_slugs
	 *
	 * @return string JSON of the unique id => settings map
	 */
	public function export( ?array $layout_slugs = null, ?array $selection_slugs = null ): string {
		$layouts_data    = $this->get_layouts_data( $layout_slugs );
		$selections_data = $this->get_selections_data( $selection_slugs );
		$data            = array_merge( $layouts_data, $selections_data );

		return self::encode_data( $data );
	}

	/**
	 * @param string[]|null $slugs
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function get_layouts_data( ?array $slugs ): array {
		$posts = self::get_posts( Hard_Layout_Cpt::cpt_name(), $slugs );
		$data  = array();

		foreach ( $posts as $post ) {
			$layout_settings = $this->layouts_settings_storage->get( $post->post_name );
			// we don't need to save defaults.
			$data[ $post->post_name ] = $layout_settings->getFieldValues( '', true );
		}

		return $data;
	}

	/**
	 * @param string[]|null $slugs
	 *
	 * @return array<string,array<string,mixed>>
	 */
	protected function get_selections_data( ?array $slugs ): array {
		$posts = self::get_posts( Hard_Post_Selection_Cpt::cpt_name(), $slugs );
		$data  = array();

		foreach ( $posts as $post ) {
			$selection_settings = $this->post_selections_settings_storage->get( $post->post_name );
			// we don't need to save defaults.
			$data[ $selection_settings->get_unique_id() ] = $selection_settings->getFieldValues( '', true );
		}

		return $data;
	}

	/**
	 * @param string[]|null $slugs
	 *
	 * @return WP_Post[]
	 */
	protected static function get_posts( string $post_type, ?array $slugs ): array {
		$is_none = is_array( $slugs ) && 0 === count( $slugs );

		if ( $is_none ) {
			return array();
		}

		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => - 1,
		);

		if ( null !== $slugs ) {
			$query_args['post_name__in'] = $slugs;
		}

		$wp_query = new WP_Query( $query_args );

		/**
		 * @var WP_Post[]
		 */
		return $wp_query->get_posts();
	}

	/**
	 * @param array<string,array<string,mixed>> $data
	 */
	protected static function encode_data( array $data ): string {
		$json = wp_json_encode( $data );

		return is_string( $json ) ?
			$json :
			'';
	}
}
