<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Adjusts the data to the current edition and license state. Unlike the version migrations,
 * it's called every time the edition changes, in either direction.
 */
interface Edition_Migration {
	public function migrate_lite_to_pro(): void;

	public function migrate_pro_to_lite(): void;
}
