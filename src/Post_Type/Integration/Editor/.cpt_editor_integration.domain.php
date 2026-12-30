<?php

namespace Org\Wplake\Advanced_Views\Post_Type\Integration\Editor;

use Architecture\Policy\Domain_Policy;
use Org\Wplake\Advanced_Views\Template\Assets\assets_domain;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\dashboard_domain;
use Org\Wplake\Advanced_Views\Post_Type\Core\post_type_domain;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Core\cpt_editor_integration_namespace;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Elementor\elementor_integration_namespace;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Gutenberg\gutenberg_integration_namespace;

class cpt_editor_integration_domain extends Domain_Policy {
	const WHITELIST_DOMAINS = [
		post_type_domain::class,
		// todo break cycle-dependency (assets <-> cpt_integration)
		assets_domain::class,
		// todo break cycle-dependency (dashboard <-> cpt_integration)
		dashboard_domain::class,
	];
	const WHITELIST_NAMESPACES = [
		'Elementor',
	];
	const WHITELIST_GLOBALS = [
		'WP_REST_Request',
	];

	const DECOUPLED_CHILDREN = [
		cpt_editor_integration_namespace::class,
		elementor_integration_namespace::class,
		gutenberg_integration_namespace::class,
	];
	const DECOUPLE_EXCEPTIONS = [
		elementor_integration_namespace::class => [ cpt_editor_integration_namespace::class ],
		gutenberg_integration_namespace::class => [ cpt_editor_integration_namespace::class ],
	];
}
