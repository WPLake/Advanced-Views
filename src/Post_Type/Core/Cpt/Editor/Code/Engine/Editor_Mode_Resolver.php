<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Engine;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\any;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-type FieldsList array<int,array<string,mixed>>
 */
final class Editor_Mode_Resolver {
	protected Instance_Factory $instance_factory;
	protected Template_Integration_Storage $template_integration_storage;
	protected Settings_Storage $settings;
	protected Cpt_Settings_Storage $cpt_settings_storage;

	public function __construct(
		Instance_Factory $instance_factory,
		Template_Integration_Storage $template_integration_storage,
		Settings_Storage $settings,
		Cpt_Settings_Storage $cpt_settings_storage
	) {
		$this->instance_factory             = $instance_factory;
		$this->template_integration_storage = $template_integration_storage;
		$this->settings                     = $settings;
		$this->cpt_settings_storage         = $cpt_settings_storage;
	}

	/**
	 * @param FieldsList $editors
	 *
	 * @return FieldsList
	 */
	public function define_editor_modes( array $editors, WP_Post $post ): array {
		$theme_settings = $this->resolve_theme_settings( $post );
		$define_mode    = fn( array $field ) => $this->define_editor_mode( $field, $theme_settings );

		return array_map( $define_mode, $editors );
	}

	/**
	 * @param array<string,mixed> $field
	 *
	 * @return array<string,mixed>
	 */
	protected function define_editor_mode( array $field, Cpt_Theme_Settings $theme_settings ): array {
		$mode = any( $field, 'mode' );

		return is_string( $mode ) ?
			$field :
			$this->apply_editor_mode( $field, $theme_settings );
	}

	protected function resolve_theme_settings( WP_Post $post ): Cpt_Theme_Settings {
		$cpt_settings = 'publish' === $post->post_status ?
			$this->cpt_settings_storage->get( $post->post_name ) :
			null;

		return $cpt_settings instanceof Cpt_Theme_Settings ?
			$cpt_settings :
			$this->settings;
	}

	/**
	 * @param array<string,mixed> $field
	 *
	 * @return array<string,mixed>
	 */
	protected function apply_editor_mode( array $field, Cpt_Theme_Settings $theme_settings ): array {
		$field_id   = string( $field, 'idSelector' );
		$field_name = Group::resolve_field_name_from_id( $field_id );

		$template_engine   = $this->instance_factory->resolve_template_field_engine( $field_name, $theme_settings );
		$field_integration = $this->template_integration_storage->resolve_integration( $template_engine );

		$field['engine'] = $template_engine;
		$field['mode']   = $field_integration instanceof Template_Integration ?
			$field_integration->get_ace_mode() :
			'_unknown';

		return $field;
	}
}
