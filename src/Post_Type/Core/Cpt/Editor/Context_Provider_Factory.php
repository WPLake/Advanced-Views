<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Code_Editor_Config;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Code_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Engine\Autocomplete_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Engine\Editor_Mode_Resolver;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field\Field_Select_Config;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;

/**
 * Builds the providers every CPT has.
 */
final class Context_Provider_Factory {
	protected Template_Integration_Storage $template_integration_storage;
	protected Settings_Storage $settings;
	protected Field_Provider_Cluster $provider_cluster;

	public function __construct(
		Template_Integration_Storage $template_integration_storage,
		Settings_Storage $settings,
		Field_Provider_Cluster $provider_cluster
	) {
		$this->template_integration_storage = $template_integration_storage;
		$this->settings                     = $settings;
		$this->provider_cluster             = $provider_cluster;
	}

	/**
	 * @return Page_Context_Provider[]
	 */
	public function create_page_providers(
		Instance_Factory $instance_factory,
		Cpt_Settings_Storage $cpt_settings_storage,
		Code_Editor_Config $editor_config,
		Field_Select_Config $select_config
	): array {
		$code_editor = $this->create_code_context_provider(
			$instance_factory,
			$cpt_settings_storage,
			$editor_config
		);

		return array(
			$code_editor,
			new Autocomplete_Context_Provider( $instance_factory, $this->template_integration_storage ),
			new Field_Context_Provider( $this->provider_cluster, $select_config ),
		);
	}

	/**
	 * @return State_Context_Provider[]
	 */
	public function create_state_providers(
		Instance_Factory $instance_factory,
		Cpt_Settings_Storage $cpt_settings_storage,
		Code_Editor_Config $editor_config
	): array {
		$code_editor = $this->create_code_context_provider(
			$instance_factory,
			$cpt_settings_storage,
			$editor_config
		);

		return array(
			$code_editor,
			new Autocomplete_Context_Provider( $instance_factory, $this->template_integration_storage ),
		);
	}

	protected function create_code_context_provider(
		Instance_Factory $instance_factory,
		Cpt_Settings_Storage $cpt_settings_storage,
		Code_Editor_Config $editor_config
	): Code_Context_Provider {
		$mode_resolver = new Editor_Mode_Resolver(
			$instance_factory,
			$this->template_integration_storage,
			$this->settings,
			$cpt_settings_storage
		);

		return new Code_Context_Provider( $mode_resolver, $editor_config );
	}
}
