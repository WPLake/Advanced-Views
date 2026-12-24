<?php

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Core;

use Architecture\Policy\Domain_Policy;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\version_domain;

class edition_domain extends Domain_Policy {
	const WHITELIST_DOMAINS = [
		// the edition migrations run right after the version migration.
		version_domain::class,
	];
}
