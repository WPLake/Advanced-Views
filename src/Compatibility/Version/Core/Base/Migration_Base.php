<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

abstract class Migration_Base extends Actor_Base implements Migration {
	protected Logger $logger;

	public function __construct( Logger $logger ) {
		$this->logger = $logger;
	}

	public function migrate_cpt_settings( Cpt_Settings $cpt_settings ): void {
	}

	public function get_upgrade_notice_text(): ?string {
		return null;
	}
}
