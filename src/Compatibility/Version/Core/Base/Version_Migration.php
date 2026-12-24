<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base;

defined( 'ABSPATH' ) || exit;


interface Version_Migration extends Migration {
	public static function introduced_version(): string;

	public function get_order(): int;
}
