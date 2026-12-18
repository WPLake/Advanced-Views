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

	public function backup_version( string $version ): void {
		$json = $this->exporter->export();

		// nothing to back up, and an empty backup would only push the real ones out.
		$is_filled = self::EMPTY_EXPORT !== $json;

		if ( $is_filled ) {
			$is_saved = $this->backup_cpt->save_backup( $version, $json );

			$this->logger->info(
				'Version backup is done',
				array(
					'version'  => $version,
					'is_saved' => $is_saved,
				)
			);

			return;
		}

		$this->logger->info( 'Version backup is skipped, there are no items', array( 'version' => $version ) );
	}
}
