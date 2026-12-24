<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;

/**
 * Runs the edition migrations on every request, once the version migration is complete.
 */
final class Edition_Migrator extends Actor_Base implements Actor {
	/**
	 * @var Edition_Migration[]
	 */
	private array $edition_migrations;

	public function __construct() {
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
		foreach ( $this->edition_migrations as $edition_migration ) {
			$edition_migration->migrate_edition();
		}
	}
}
