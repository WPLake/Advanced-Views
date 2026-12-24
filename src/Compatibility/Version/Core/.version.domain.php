<?php

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core;

use Architecture\Policy\Domain_Policy;
use Org\Wplake\Advanced_Views\Compatibility\Backup\backup_domain;
use Org\Wplake\Advanced_Views\Field_Provider\Core\field_provider_domain;
use Org\Wplake\Advanced_Views\Post_Type\Core\post_type_domain;

class version_domain extends Domain_Policy {
	const WHITELIST_DOMAINS = [
		// todo break cycle-dependency (migration <-> backup)
		backup_domain::class,
		field_provider_domain::class,
		post_type_domain::class,
	];
}
