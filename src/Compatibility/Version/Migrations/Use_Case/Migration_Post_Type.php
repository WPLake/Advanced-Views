<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;

final class Migration_Post_Type extends Migration_Base {
	private Plugin_Cpt $from_cpt;
	private Plugin_Cpt $to_cpt;
	private Cpt_Settings_Storage $cpt_settings_storage;

	public function __construct(
		Logger $logger,
		Cpt_Settings_Storage $cpt_settings_storage,
		Plugin_Cpt $from_cpt,
		Plugin_Cpt $to_cpt
	) {
		parent::__construct( $logger );

		$this->from_cpt             = $from_cpt;
		$this->to_cpt               = $to_cpt;
		$this->cpt_settings_storage = $cpt_settings_storage;
	}

	public function migrate(): void {
		$this->replace_type_in_posts_table();

		$this->replace_type_in_file_system();

		// the item lists could be cached before the renaming (e.g. by the backup), so they're stale now.
		$this->cpt_settings_storage->reset_cache();
	}

	public function replace_type_in_file_system(): void {
		$theme_store = $this->cpt_settings_storage->get_theme_store();

		if ( $theme_store->is_active() ) {
			$base_folder = $theme_store->get_base_folder();

			$this->rename_cpt_folder( $base_folder );
		} else {
			$log_args = $this->get_log_args();

			$this->logger->info( 'File system is not active, skipping folder replacement', $log_args );
		}
	}

	protected function replace_type_in_posts_table(): void {
		global $wpdb;

		$to_name   = $this->to_cpt->cpt_name();
		$from_name = $this->from_cpt->cpt_name();

		// @phpcs:ignore
		$query = $wpdb->prepare(
			"UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s",
			$to_name,
			$from_name
		);
		// @phpcs:ignore
		$update_response = $wpdb->query( $query );

		$updated_rows_count = intval( $update_response );
		$details            = array( 'updated_rows_count' => $updated_rows_count );
		$log_args           = $this->get_log_args( $details );

		$this->logger->info( 'Replaced post type in posts table.', $log_args );
	}

	protected function rename_cpt_folder( string $base_folder ): void {
		$wp_filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		$from_folder = $this->from_cpt->folder_name();
		$to_folder   = $this->to_cpt->folder_name();
		$from_path   = sprintf( '%s/%s', $base_folder, $from_folder );
		$to_path     = sprintf( '%s/%s', $base_folder, $to_folder );

		if ( $wp_filesystem->exists( $from_path ) ) {
			$wp_filesystem->move( $from_path, $to_path );

			$details  = array(
				'from_path' => $from_path,
				'to_path'   => $to_path,
			);
			$log_args = $this->get_log_args( $details );

			$this->logger->info( 'Renamed folder in file system.', $log_args );
		} else {
			$details  = array( 'from_path' => $from_path );
			$log_args = $this->get_log_args( $details );

			$this->logger->info( 'Skipping folder renaming: folder does not exist.', $log_args );
		}
	}

	/**
	 * @param array<string,mixed> $details
	 *
	 * @return array<string,mixed>
	 */
	protected function get_log_args( array $details = array() ): array {
		$from_cpt_name = $this->from_cpt->cpt_name();
		$to_cpt_name   = $this->to_cpt->cpt_name();

		return array_merge(
			array(
				'from_cpt_name' => $from_cpt_name,
				'to_cpt_name'   => $to_cpt_name,
			),
			$details
		);
	}
}
