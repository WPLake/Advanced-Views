<?php

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Selection;

use Org\Wplake\Advanced_Views\Field_Provider\Core\field_provider_domain;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\post_query_domain;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Entity\entity_query_domain;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\meta_query_domain;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Taxonomy\taxonomy_query_domain;

class selection_query_domain extends post_query_domain {
	const WHITELIST_DOMAINS = [
		parent::class,
		...parent::WHITELIST_DOMAINS,
		field_provider_domain::class,
		entity_query_domain::class,
		meta_query_domain::class,
		taxonomy_query_domain::class,
	];
}
