<?php

namespace Org\Wplake\Advanced_Views\Compatibility\Backup;

use Architecture\Policy\Domain_Policy;
use Org\Wplake\Advanced_Views\Post_Type\Core\post_type_domain;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\layout_cpt_domain;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\post_selection_cpt_domain;

class backup_domain extends Domain_Policy {
	const WHITELIST_DOMAINS = [
		post_type_domain::class,
		// todo break cycle-dependency (layouts <-> backup)
		layout_cpt_domain::class,
		// todo break cycle-dependency (selections <-> backup)
		post_selection_cpt_domain::class,
	];
	const WHITELIST_GLOBALS = [
		'WP_Post',
		'WP_Query',
	];
}
