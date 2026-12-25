<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Engine;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use WP_Post;

final class Autocomplete_Context_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Instance_Factory $instance_factory;
	protected Template_Integration_Storage $template_integration_storage;

	public function __construct(
		Instance_Factory $instance_factory,
		Template_Integration_Storage $template_integration_storage
	) {
		$this->instance_factory             = $instance_factory;
		$this->template_integration_storage = $template_integration_storage;
	}

	public function get_page_js_context( WP_Post $post ): array {
		$variables = 'publish' === $post->post_status ?
			$this->instance_factory->get_autocomplete_variables( $post->post_name ) :
			array();

		return array(
			'autocompleteVariables' => $variables,
			'enginesMeta'           => $this->compose_engines_meta(),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		return array(
			'autocompleteVariables' => $this->instance_factory->get_autocomplete_variables( $post->post_name ),
		);
	}

	/**
	 * @return array<mixed>
	 */
	protected function compose_engines_meta(): array {
		$integrations = $this->template_integration_storage->get_integrations();
		$compose_meta = fn( Template_Integration $integration ) => array(
			'autocompleteFunctions' => $integration->get_autocomplete_functions(),
			'autocompleteFilters'   => $integration->get_autocomplete_filters(),
			'provocativeSymbolsMap' => $integration->get_provocative_symbols_map(),
		);

		return array_map( $compose_meta, $integrations );
	}
}
