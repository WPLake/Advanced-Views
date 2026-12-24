<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin;

/**
 * Runs the edition migrations on every request, once the version migration is complete.
 */
final class Edition_Migrator extends Actor_Base implements Actor {
	/**
	 * @var Edition_Migration[]
	 */
	private array $edition_migrations;
	private Plugin $plugin;

	public function __construct( Plugin $plugin ) {
		$this->plugin             = $plugin;
		$this->edition_migrations = array();
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		// avoid requests with incomplete hooks cycle.
		return $route_detector->is_complete_cycle_request();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action(
			'wp_loaded',
			array( $this, 'migrate_edition' ),
			Version_Migrator::VERSION_COMPLETION_PRIORITY + 1
		);
	}

	/**
	 * @param Edition_Migration[] $edition_migrations
	 */
	public function add_edition_migrations( array $edition_migrations ): void {
		$this->edition_migrations = array_merge( $this->edition_migrations, $edition_migrations );
	}

	public function migrate_edition(): void {
		// an inactive license counts as Lite.
		$is_pro = $this->plugin->is_activated_pro();

		foreach ( $this->edition_migrations as $edition_migration ) {
			if ( $is_pro ) {
				$edition_migration->migrate_lite_to_pro();
			} else {
				$edition_migration->migrate_pro_to_lite();
			}
		}
	}
}
