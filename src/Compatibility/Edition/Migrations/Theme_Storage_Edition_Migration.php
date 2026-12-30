<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\Edition_Migration;
use Org\Wplake\Advanced_Views\Compatibility\Locker\Concurrent_Locker;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage\Theme_Storage_Switcher;

/**
 * Turns off the theme storage when it isn't available (Lite, or Pro without an active license).
 */
final class Theme_Storage_Edition_Migration implements Edition_Migration {
	private Theme_Storage_Switcher $theme_storage_switcher;
	private Logger $logger;
	private Concurrent_Locker $locker;

	public function __construct(
		Theme_Storage_Switcher $theme_storage_switcher,
		Logger $logger,
		Concurrent_Locker $locker
	) {
		$this->theme_storage_switcher = $theme_storage_switcher;
		$this->logger                 = $logger;
		$this->locker                 = $locker;
	}

	// the theme storage is enabled back only manually.
	public function activate_pro_features(): void {
	}

	public function deactivate_pro_features(): void {
		// a busy lock means a concurrent request is migrating, so it's left to that request or a later one.
		$is_lock_acquired = $this->theme_storage_switcher->is_active() &&
			$this->locker->acquire_lock();

		if ( $is_lock_acquired ) {
			$this->deactivate_with_lock();
		}
	}

	protected function deactivate_with_lock(): void {
		try {
			// another request may have deactivated since this one read the disk.
			$this->theme_storage_switcher->reset_folder_state();

			if ( $this->theme_storage_switcher->is_active() ) {
				$this->deactivate_theme_storage();
			}
		} finally {
			$this->locker->release_lock();
		}
	}

	protected function deactivate_theme_storage(): void {
		$is_deactivated = $this->theme_storage_switcher->soft_deactivate();

		$this->logger->info(
			'Theme storage is not available, automatic deactivation',
			array( 'is_deactivated' => $is_deactivated )
		);
	}
}
