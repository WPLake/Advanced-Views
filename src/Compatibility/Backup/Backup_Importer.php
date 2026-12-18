<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

final class Backup_Importer {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Cpt_Settings_Migrator $cpt_settings_migrator;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Cpt_Settings_Migrator $cpt_settings_migrator
	) {
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->cpt_settings_migrator            = $cpt_settings_migrator;
	}

	/**
	 * Creates the missing items and overrides the existing ones.
	 *
	 * @param array<int|string,mixed> $json_data unique id => settings map
	 *
	 * @return array<string,array<int|string>> keys: success_layout_ids, success_selection_ids (post ids),
	 *                                         fail_layout_ids, fail_selection_ids (unique ids)
	 * @throws Exception
	 */
	public function import( array $json_data ): array {
		$entries = array_filter( $json_data, 'is_array' );
		$result  = array(
			'success_layout_ids'    => array(),
			'success_selection_ids' => array(),
			'fail_layout_ids'       => array(),
			'fail_selection_ids'    => array(),
		);

		foreach ( $entries as $unique_id => $details ) {
			$unique_id = (string) $unique_id;
			$is_layout = self::is_layout_id( $unique_id );
			$details   = arr( $details );
			$item_data = self::string_keys( $details );
			$post_id   = $this->import_item(
				$unique_id,
				$item_data,
				$is_layout
			);
			$is_done   = is_int( $post_id );
			$key       = self::get_result_key( $is_layout, $is_done );

			$result[ $key ][] = $is_done ?
				$post_id :
				$unique_id;
		}

		return $result;
	}

	/**
	 * @param array<string,mixed> $details
	 *
	 * @return int|null post id, null when the item can't be created
	 * @throws Exception
	 */
	protected function import_item( string $unique_id, array $details, bool $is_layout ): ?int {
		$data_storage = $is_layout ?
			$this->layouts_settings_storage :
			$this->post_selections_settings_storage;
		$title        = self::get_title( $details, $is_layout );

		// get item, maybe it's already exists (then we'll override it).
		$cpt_data = $data_storage->get( $unique_id );

		// insert if missing.
		$cpt_data = $cpt_data->isLoaded() ?
			$cpt_data :
			$data_storage->create_new(
				'publish',
				$title,
				null,
				$unique_id
			);

		if ( $cpt_data instanceof Cpt_Settings ) {
			// load all the old data. It'll also override the unique id if the instance is just made, that's right as id kept the same.
			$origin_post_id = $cpt_data->get_post_id();

			$cpt_data->load(
				$origin_post_id,
				'',
				$details
			);
			$this->cpt_settings_migrator->migrate_cpt_settings( $cpt_data );

			$data_storage->save( $cpt_data );

			// there is no sense to call the 'performSaveActions' method.

			return $cpt_data->get_post_id();
		}

		return null;
	}

	protected static function is_layout_id( string $unique_id ): bool {
		$prefix_position = strpos( $unique_id, Layout_Settings::UNIQUE_ID_PREFIX );

		return is_int( $prefix_position );
	}

	protected static function get_result_key( bool $is_layout, bool $is_done ): string {
		$kind   = $is_layout ?
			'layout' :
			'selection';
		$status = $is_done ?
			'success' :
			'fail';

		return sprintf( '%s_%s_ids', $status, $kind );
	}

	/**
	 * @param array<string,mixed> $details
	 */
	protected static function get_title( array $details, bool $is_layout ): string {
		$title_field = $is_layout ?
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TITLE ) :
			Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_TITLE );
		$title       = $details[ $title_field ] ?? '';

		return is_string( $title ) ?
			$title :
			'';
	}

	/**
	 * @param array<int|string,mixed> $data
	 *
	 * @return array<string,mixed>
	 */
	protected static function string_keys( array $data ): array {
		$result = array();

		foreach ( $data as $key => $value ) {
			$result[ (string) $key ] = $value;
		}

		return $result;
	}
}
