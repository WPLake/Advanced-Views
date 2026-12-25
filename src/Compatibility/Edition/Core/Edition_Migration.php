<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Adjusts the data to the current edition and license state. Unlike the version migrations,
 * it's called on every request, so it must be cheap and a no-op once the data is adjusted.
 */
interface Edition_Migration {
	public function activate_pro_features(): void;

	public function deactivate_pro_features(): void;
}
