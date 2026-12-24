<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Bridge\Cli\Backup_Cli_Provider;
use Org\Wplake\Advanced_Views\Bridge\Cli\Cli_Provider;
use Org\Wplake\Advanced_Views\Bridge\Cli\Storage_Cli_Provider;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;

final class Bridge_Bootstrap extends Bootstrap_Base {
	public static function get_actor_classes(): array {
		return array(
			Shortcode_Renderers::class,
			Cli_Provider::class,
			Storage_Cli_Provider::class,
			Backup_Cli_Provider::class,
		);
	}
}
