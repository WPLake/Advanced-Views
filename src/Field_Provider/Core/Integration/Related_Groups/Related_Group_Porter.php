<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;

/**
 * Exports and imports the field groups a Layout relies on.
 */
final class Related_Group_Porter {
	protected Field_Provider_Cluster $provider_cluster;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster = $provider_cluster;
	}

	/**
	 * @param array<string, string> $import_files name => content
	 */
	public function import_related_group_files( array $import_files ): Related_Groups_Import_Result {
		$providers = $this->provider_cluster->get_provider_cluster();

		return Related_Groups_Exporter::import_files( $providers, $import_files );
	}

	/**
	 * @return array<string, string> fileName => content
	 */
	public function get_related_group_export_files( Layout_Settings $layout_settings ): array {
		$providers      = $this->provider_cluster->get_provider_cluster();
		$related_groups = $this->get_related_group_ids( $layout_settings );

		return Related_Groups_Exporter::get_export_files( $providers, $related_groups );
	}

	/**
	 * @return string[]
	 */
	public function get_export_file_names(): array {
		$export_file_names = array();

		$providers    = $this->provider_cluster->get_provider_cluster();
		$vendor_names = array_keys( $providers );

		foreach ( $vendor_names as $vendor_name ) {
			$export_file_names[] = sprintf( '%s.json', $vendor_name );
		}

		return $export_file_names;
	}

	/**
	 * @return array<string, string[]> vendorName => groupIds (not unique)
	 */
	protected function get_related_group_ids( Layout_Settings $layout_settings ): array {
		$related_groups = array();
		$providers      = $this->provider_cluster->get_provider_cluster();

		foreach ( $layout_settings->items as $item ) {
			$group_id    = $item->field->get_group_id();
			$vendor_name = $this->provider_cluster->get_vendor_name_by_key( $item->field->key );

			if ( key_exists( $vendor_name, $providers ) ) {
				$related_groups[ $vendor_name ] ??= array();
				$related_groups[ $vendor_name ][] = $group_id;
			}
		}

		return $related_groups;
	}
}
