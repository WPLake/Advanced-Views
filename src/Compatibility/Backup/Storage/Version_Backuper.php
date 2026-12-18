<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup\Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Exporter;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

final class Version_Backuper {
	const EMPTY_EXPORT = '[]';

	private Backup_Exporter $exporter;
	private Cpt_Backup $backup_cpt;
	private Logger $logger;

	public function __construct( Backup_Exporter $exporter, Cpt_Backup $backup_cpt, Logger $logger ) {
		$this->exporter   = $exporter;
		$this->backup_cpt = $backup_cpt;
		$this->logger     = $logger;
	}

	/**
	 * Automatic backup (version migration): an existing backup of the version is kept as is.
	 */
	public function add_version_backup( string $version ): void {
		$json = $this->get_filled_export( $version );

		if ( null !== $json ) {
			$is_saved = $this->backup_cpt->add_new_backup( $version, $json );

			$this->log_backup( $version, $is_saved );
		}
	}

	/**
	 * Manual backup (Tools): an existing backup of the version is replaced.
	 */
	public function rewrite_version_backup( string $version ): void {
		$json = $this->get_filled_export( $version );

		if ( null !== $json ) {
			$is_saved = $this->backup_cpt->rewrite_backup( $version, $json );

			$this->log_backup( $version, $is_saved );
		}
	}

	protected function get_filled_export( string $version ): ?string {
		$json = $this->exporter->export();

		// nothing to back up, and an empty backup would only push the real ones out.
		if ( self::EMPTY_EXPORT !== $json ) {
			return $json;
		}

		$this->logger->info( 'Version backup is skipped, there are no items', array( 'version' => $version ) );

		return null;
	}

	protected function log_backup( string $version, bool $is_saved ): void {
		$this->logger->info(
			'Version backup is done',
			array(
				'version'  => $version,
				'is_saved' => $is_saved,
			)
		);
	}
}
