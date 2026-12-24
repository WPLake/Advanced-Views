<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations\Theme_Storage_Edition_Migration;
use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\Edition_Migration;
use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\Edition_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;

final class Edition_Migrations_Factory extends Factory_Base {
	public function edition_migrator(): Edition_Migrator {
		$migration_classes   = self::edition_migrations();
		$migration_instances = array_map(
			fn( string $class_name ): Edition_Migration => $this->resolve( $class_name ),
			$migration_classes
		);

		$migrator = $this->resolve( Edition_Migrator::class );
		$migrator->add_edition_migrations( $migration_instances );

		return $migrator;
	}

	/**
	 * @return class-string<Edition_Migration>[]
	 */
	protected static function edition_migrations(): array {
		return array(
			Theme_Storage_Edition_Migration::class,
		);
	}
}
