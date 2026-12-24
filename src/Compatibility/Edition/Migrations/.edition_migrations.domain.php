<?php

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations;

use Architecture\Policy\Domain_Policy;
use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\edition_domain;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\version_domain;

class edition_migrations_domain extends Domain_Policy {
	const WHITELIST_DOMAINS = [
		edition_domain::class,
		version_domain::class,
	];
}
