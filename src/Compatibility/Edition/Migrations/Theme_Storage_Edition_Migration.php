<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\Edition_Migration;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage_Switcher;

/**
 * Turns off the theme storage once it isn't available anymore (Lite, or Pro without an active license).
 */
final class Theme_Storage_Edition_Migration implements Edition_Migration {
	private Settings_Storage $settings_storage;
	private Theme_Storage_Switcher $theme_storage_switcher;
	private Logger $logger;

	public function __construct(
		Settings_Storage $settings_storage,
		Theme_Storage_Switcher $theme_storage_switcher,
		Logger $logger
	) {
		$this->settings_storage       = $settings_storage;
		$this->theme_storage_switcher = $theme_storage_switcher;
		$this->logger                 = $logger;
	}

	// the theme storage is enabled back only manually.
	public function migrate_lite_to_pro(): void {
	}

	public function migrate_pro_to_lite(): void {
		$this->theme_storage_switcher->reset_folder_state();

		if ( $this->is_deactivation_needed() ) {
			$is_deactivated = $this->theme_storage_switcher->soft_deactivate();

			$this->logger->info(
				'Theme storage is not available, automatic deactivation',
				array( 'is_deactivated' => $is_deactivated )
			);
		}
	}

	protected function is_deactivation_needed(): bool {
		$is_used      = $this->settings_storage->is_theme_storage_used();
		$is_available = $this->theme_storage_switcher->is_available();
		$is_active    = $this->theme_storage_switcher->is_active();
		$is_needed    = $is_used && ! $is_available && $is_active;

		return $is_needed;
	}
}
