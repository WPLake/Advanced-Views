<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Locker\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Locker\Migration_Notice;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;

final class Locker_Bootstrap extends Bootstrap_Base {
	public static function get_actor_classes(): array {
		return array( Migration_Notice::class );
	}
}
