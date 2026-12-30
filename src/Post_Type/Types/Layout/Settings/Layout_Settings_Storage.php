<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use WP_Post;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class Layout_Settings_Storage extends Cpt_Settings_Storage {
	private Layout_Settings $layout_settings;
	/**
	 * @var array<string,Layout_Settings>
	 */
	private array $items;

	public function __construct(
		Logger $logger,
		Field_File_Store $file_store,
		Fs_Fields $fs_fields,
		Item_Index $item_index,
		Layout_Derived_File_Composer $derived_file_composer,
		Layout_Settings $layout_settings
	) {
		parent::__construct(
			$logger,
			$file_store,
			$fs_fields,
			$item_index,
			$derived_file_composer
		);

		$this->layout_settings = $layout_settings->getDeepClone();
		$this->items           = array();
	}

	public function replace( string $unique_id, Cpt_Settings $cpt_settings ): void {
		if ( $cpt_settings instanceof Layout_Settings ) {
			$this->items[ $unique_id ] = $cpt_settings;
		}
	}

	public function reset_cache(): self {
		$this->items = array();

		$this->reset_item_lists();

		return $this;
	}

	/**
	 * @throws Exception
	 */
	public function get(
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): Layout_Settings {
		if ( key_exists( $unique_id, $this->items ) ) {
			return $this->items[ $unique_id ];
		}

		$layout_settings = $this->layout_settings->getDeepClone();

		$this->load(
			$layout_settings,
			$unique_id,
			$is_force_from_db,
			$is_force_from_fs
		);

		// cache only existing items.
		if ( $layout_settings->isLoaded() ) {
			$this->items[ $unique_id ] = $layout_settings;
		}

		return $layout_settings;
	}

	public function create_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): ?Layout_Settings {
		$unique_id = $this->make_new(
			$post_status,
			$title,
			$author_id,
			$unique_id
		);

		$is_created = strlen( $unique_id ) > 0;

		return $is_created ?
			$this->get( $unique_id ) :
			null;
	}

	/**
	 * @return Layout_Settings[]
	 */
	public function get_all_with_meta_group_in_use( string $meta_group_id ): array {
		// the DB query is faster than parsing json for all and finding the ones with the group.
		$db_views      = $this->get_db_views_with_meta_group( $meta_group_id );
		$fs_only_views = $this->get_fs_only_views_with_meta_group( $meta_group_id );

		return array_merge( $db_views, $fs_only_views );
	}

	/**
	 * @return Layout_Settings[]
	 * @throws Exception
	 */
	public function get_all_with_gutenberg_block_active_feature(): array {
		// the DB query is faster than parsing json for all and finding the ones with the feature.
		$db_views      = $this->get_db_views_with_gutenberg_block();
		$fs_only_views = $this->get_fs_only_views_with_gutenberg_block();

		return array_merge( $db_views, $fs_only_views );
	}

	/**
	 * @return Layout_Settings[]
	 */
	protected function get_db_views_with_meta_group( string $meta_group_id ): array {
		global $wpdb;

		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();
		$query           = $wpdb->prepare(
			"SELECT * from {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish'
                      AND FIND_IN_SET(%s,post_content_filtered) > 0",
			$layout_cpt_name,
			$meta_group_id
		);
		/**
		 * @var WP_Post[] $related_views
		 */
		// @phpcs:ignore
		$related_views = $wpdb->get_results( $query );

		return $this->get_views_by_posts( $related_views );
	}

	/**
	 * @return Layout_Settings[]
	 */
	protected function get_db_views_with_gutenberg_block(): array {
		$args     = array(
			'post_type'                                  => Hard_Layout_Cpt::cpt_name(),
			'post_status'                                => 'publish',
			'posts_per_page'                             => - 1,
			Layout_Settings::POST_FIELD_IS_HAS_GUTENBERG => Layout_Settings::POST_VALUE_IS_HAS_GUTENBERG,
		);
		$wp_query = new WP_Query( $args );
		/**
		 * @var WP_Post[] $posts
		 */
		$posts = $wp_query->get_posts();

		return $this->get_views_by_posts( $posts );
	}

	/**
	 * @param WP_Post[] $posts
	 *
	 * @return Layout_Settings[]
	 */
	protected function get_views_by_posts( array $posts ): array {
		return array_map(
			fn( $post ): Layout_Settings => $this->get( $post->post_name ),
			$posts
		);
	}

	/**
	 * Json-only items can be filtered only by parsing them (there is no other way atm).
	 *
	 * @return Layout_Settings[]
	 */
	protected function get_fs_only_views_with_meta_group( string $meta_group_id ): array {
		$fs_only_views = $this->get_postless_views();

		return array_filter(
			$fs_only_views,
			fn( Layout_Settings $view ) => self::is_using_meta_group( $view, $meta_group_id )
		);
	}

	/**
	 * @return Layout_Settings[]
	 */
	protected function get_fs_only_views_with_gutenberg_block(): array {
		$fs_only_views = $this->get_postless_views();

		return array_filter(
			$fs_only_views,
			fn( Layout_Settings $view ) => 'off' !== $view->gutenberg_block_vendor
		);
	}

	/**
	 * @return Layout_Settings[]
	 */
	protected function get_postless_views(): array {
		$post_ids = $this->get_item_index()
			->get_post_ids();

		$postless_ids = array_filter(
			$post_ids,
			fn( $post_id ) => 0 === $post_id
		);
		$unique_ids   = array_keys( $postless_ids );

		return array_map(
			fn( string $unique_id ): Layout_Settings => $this->get( $unique_id ),
			$unique_ids
		);
	}

	protected function get_unique_id_field_name(): string {
		return Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_UNIQUE_ID );
	}

	protected function get_title_field_name(): string {
		return Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TITLE );
	}

	protected static function is_using_meta_group( Layout_Settings $layout_settings, string $meta_group_id ): bool {
		$used_meta_group_ids = $layout_settings->get_used_meta_group_ids();

		return in_array(
			$meta_group_id,
			$used_meta_group_ids,
			true
		);
	}
}
