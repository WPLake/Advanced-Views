<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Layout_Instance;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Field_Value\Item_Field_Reader;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Source\Layout_Source;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Source\Post\Post_Source;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Template_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Variables\Multi\Multi_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Rendering\Variables\Single\Single_Variable_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_REST_Request;

final class Layout_Factory extends Instance_Factory {
	private Layout_Settings_Storage $layouts_settings_storage;
	protected Field_Provider_Cluster $provider_cluster;
	protected Html_Renderer $html_renderer;
	protected Logger $logger;
	protected Single_Variable_Builder $single_variable_builder;
	protected Multi_Variable_Builder $multi_variable_builder;
	protected Template_Renderer $template_renderer;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Field_Provider_Cluster $provider_cluster,
		Html_Renderer $html_renderer,
		Single_Variable_Builder $single_variable_builder,
		Multi_Variable_Builder $multi_variable_builder,
		Template_Renderer $template_renderer,
		Logger $logger
	) {
		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->provider_cluster         = $provider_cluster;
		$this->html_renderer            = $html_renderer;
		$this->logger                   = $logger;
		$this->single_variable_builder   = $single_variable_builder;
		$this->multi_variable_builder = $multi_variable_builder;
		$this->template_renderer        = $template_renderer;
	}

	public function get_template_fields( Cpt_Theme_Settings $theme_settings ): array {
		$template_engine = $theme_settings->get_template_engine();

		return array(
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_PHP_VARIABLES ) => $theme_settings->get_controller_template_engine(),
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP ) => $template_engine,
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP ) => $template_engine,
		);
	}

	/**
	 * @param mixed[]|null $local_data
	 */
	public function create_layout(
		Layout_Source $source,
		string $unique_view_id,
		?Layout_Settings $layout_settings = null,
		string $classes = '',
		?array $local_data = null
	): Layout_Instance {
		$layout_settings ??= $this->layouts_settings_storage->get( $unique_view_id );

		return $this->create_layout_instance(
			$source,
			$layout_settings,
			$classes,
			$local_data
		);
	}

	/**
	 * @return array<int|string,mixed>
	 */
	public function get_ajax_response( string $unique_id ): array {
		$layout = $this->create_flat_layout_instance( $unique_id );

		return $layout->get_ajax_response();
	}

	/**
	 * @return array<int|string,mixed>
	 */
	public function get_rest_api_response( string $unique_id, WP_REST_Request $wprest_request ): array {
		$layout = $this->create_flat_layout_instance( $unique_id );

		return $layout->get_rest_api_response( $wprest_request );
	}

	protected function create_flat_layout_instance( string $unique_id ): Layout_Instance {
		$settings = $this->layouts_settings_storage->get( $unique_id );

		$source = new Post_Source();

		return $this->create_layout_instance(
			$source,
			$settings,
			''
		);
	}

	/**
	 * @param mixed[]|null $local_data
	 */
	protected function create_layout_instance(
		Layout_Source $source,
		Layout_Settings $settings,
		string $classes,
		?array $local_data = null
	): Layout_Instance {
		$field_reader = new Item_Field_Reader( $this->provider_cluster, $local_data );

		return new Layout_Instance(
			$field_reader,
			$this->single_variable_builder,
			$this->multi_variable_builder,
			$this->template_renderer,
			$settings,
			$source,
			$this->html_renderer,
			$this->logger,
			$classes
		);
	}

	protected function get_template_variables_for_validation( string $unique_id ): array {
		$source = new Post_Source();
		$layout = $this->create_layout(
			$source,
			$unique_id
		);

		return $layout->get_template_variables_for_validation();
	}
}
