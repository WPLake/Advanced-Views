<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Adjusts the data to the current edition and license state. Unlike the version migrations, it's called on every request.
 */
interface Edition_Migration {
	public function migrate_edition(): void;
}
