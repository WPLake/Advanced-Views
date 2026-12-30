<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Selection\Selection_Query_Builder;

/**
 * Composes the WP_Query arguments of a Selection, without running the query.
 */
final class Query_Preview_Composer {
	private Selection_Query_Builder $query_builder;

	public function __construct( Selection_Query_Builder $query_builder ) {
		$this->query_builder = $query_builder;
	}

	public function compose_query_preview( Post_Selection_Settings $selection_settings ): string {
		$query_context = Query_Context::new_instance()
			->set_post_id( $selection_settings->preview_context_post );

		$this->query_builder->set_query_context( $query_context );

		$query_args = $this->query_builder->build_post_query( $selection_settings );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
		return print_r( $query_args, true );
	}
}
