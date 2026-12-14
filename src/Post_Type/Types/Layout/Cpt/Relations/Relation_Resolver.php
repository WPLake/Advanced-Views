<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Relations;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;

/**
 * @phpstan-type Relation_Link array{title:string,url:string}
 */
class Relation_Resolver {
	private Field_Provider_Cluster $provider_cluster;
	private Layout_Settings_Storage $layouts_settings_storage;

	public function __construct(
		Field_Provider_Cluster $provider_cluster,
		Layout_Settings_Storage $layouts_settings_storage
	) {
		$this->provider_cluster         = $provider_cluster;
		$this->layouts_settings_storage = $layouts_settings_storage;
	}

	/**
	 * @return Relation_Link[]
	 */
	public function resolve_group_links( Layout_Settings $layout_settings ): array {
		$group_ids = $layout_settings->get_used_meta_group_ids();
		$links     = array();

		foreach ( $group_ids as $group_id ) {
			$group_link = $this->provider_cluster->get_group_link_by_group_id( $group_id );

			if ( is_array( $group_link ) ) {
				$links[] = array(
					'title' => $group_link['title'],
					'url'   => $group_link['url'],
				);
			}
		}

		return $links;
	}

	/**
	 * @return Relation_Link[]
	 */
	public function resolve_layout_links( Layout_Settings $layout_settings ): array {
		$unique_ids = static::get_related_layout_unique_ids( $layout_settings );
		$links      = array();

		foreach ( $unique_ids as $unique_id ) {
			$related = $this->layouts_settings_storage->get( $unique_id );
			$links[] = array(
				'title' => $related->title,
				'url'   => $related->get_edit_post_link(),
			);
		}

		return $links;
	}

	/**
	 * @return string[]
	 */
	protected static function get_related_layout_unique_ids( Layout_Settings $layout_settings ): array {
		$related_ids = array();

		foreach ( $layout_settings->items as $item ) {
			$layout_id = $item->field->acf_view_id;
			$is_filled = strlen( $layout_id ) > 0;

			if ( $is_filled ) {
				$related_ids[] = $layout_id;
			}
		}

		$unique_ids = array_unique( $related_ids );

		return array_values( $unique_ids );
	}
}
