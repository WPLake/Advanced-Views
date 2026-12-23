<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Migration_Backuper;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;

final class Backup_Bootstrap extends Bootstrap_Base {
	public static function get_actor_classes(): array {
		return array( Cpt_Backup::class, Migration_Backuper::class );
	}
}
