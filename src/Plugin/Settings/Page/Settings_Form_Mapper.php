<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings\Page;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Git_Repository;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Plugin_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Translates between the settings form (ACF field values) and the stored settings.
 */
final class Settings_Form_Mapper {
	private Plugin_Settings $settings;
	private Settings_Storage $settings_storage;
	private Layout_Settings_Storage $layouts_settings_storage;
	private Git_Repository $git_repository;

	public function __construct(
		Plugin_Settings $settings,
		Settings_Storage $settings_storage,
		Layout_Settings_Storage $layouts_settings_storage,
		Git_Repository $git_repository
	) {
		$this->settings                 = $settings;
		$this->settings_storage         = $settings_storage;
		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->git_repository           = $git_repository->getDeepClone();
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_acf_field_values(): array {
		$field_values = $this->get_field_values();

		$acf_field_values = array();

		foreach ( $field_values as $field_name => $value ) {
			$acf_field_name = Plugin_Settings::getAcfFieldName( $field_name );

			$acf_field_values[ $acf_field_name ] = $value;
		}

		return $acf_field_values;
	}

	public function update_storage(): void {
		$this->settings_storage->set_is_dev_mode( $this->settings->is_dev_mode );
		$this->settings_storage->set_live_reload_interval_seconds( $this->settings->live_reload_interval_seconds );
		$this->settings_storage->set_live_reload_inactive_delay_seconds( $this->settings->live_reload_inactive_delay_seconds );
		$this->settings_storage->set_template_engine( $this->settings->template_engine );
		$this->settings_storage->set_web_components_type( $this->settings->web_components_type );
		$this->settings_storage->set_classes_generation( $this->settings->classes_generation );
		$this->settings_storage->set_is_cpt_admin_optimization_enabled( $this->settings->is_cpt_admin_optimization_enabled );
		$this->settings_storage->set_sass_template( $this->settings->sass_template );
		$this->settings_storage->set_is_automatic_reports_disabled( $this->settings->is_automatic_reports_disabled );

		$git_repositories = $this->get_git_repositories_data();

		$this->settings_storage->set_git_repositories( $git_repositories );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_field_values(): array {
		$theme_store  = $this->layouts_settings_storage->get_theme_store();
		$is_fs_active = $theme_store->is_active();

		return array(
			Plugin_Settings::FIELD_IS_DEV_MODE            => $this->settings_storage->is_dev_mode(),
			Plugin_Settings::FIELD_IS_FILE_SYSTEM_STORAGE => $is_fs_active,
			Plugin_Settings::FIELD_GIT_REPOSITORIES       => $this->resolve_git_repositories(),
			Plugin_Settings::FIELD_IS_AUTOMATIC_REPORTS_DISABLED => $this->settings_storage->is_automatic_reports_disabled(),
			Plugin_Settings::FIELD_TEMPLATE_ENGINE        => $this->settings_storage->get_template_engine(),
			Plugin_Settings::FIELD_WEB_COMPONENTS_TYPE    => $this->settings_storage->get_web_component_type(),
			Plugin_Settings::FIELD_CLASSES_GENERATION     => $this->settings_storage->get_classes_generation(),
			Plugin_Settings::FIELD_IS_CPT_ADMIN_OPTIMIZATION_ENABLED => $this->settings_storage->is_cpt_admin_optimization_enabled(),
			Plugin_Settings::FIELD_SASS_TEMPLATE          => $this->settings_storage->get_sass_code(),
			Plugin_Settings::FIELD_LIVE_RELOAD_INTERVAL_SECONDS => $this->settings_storage->get_live_reload_interval_seconds(),
			Plugin_Settings::FIELD_LIVE_RELOAD_INACTIVE_DELAY_SECONDS => $this->settings_storage->get_live_reload_inactive_delay_seconds(),
		);
	}

	/**
	 * @return mixed[]
	 */
	protected function resolve_git_repositories(): array {
		$this->settings->git_repositories = $this->create_git_repositories();

		$field_name = Plugin_Settings::getAcfFieldName( Plugin_Settings::FIELD_GIT_REPOSITORIES );
		$repeater   = $this->get_repeater_value( $field_name );
		$value      = Group::convertRepeaterFieldValues(
			$field_name,
			$repeater,
			false
		);

		$this->settings->git_repositories = array();

		return $value;
	}

	/**
	 * @return mixed[]
	 */
	protected function get_repeater_value( string $field_name ): array {
		$values = $this->settings->getFieldValues();

		return arr( $values, $field_name );
	}

	/**
	 * @return Git_Repository[]
	 */
	protected function create_git_repositories(): array {
		$repositories_data = $this->settings_storage->get_git_repositories();

		return array_map(
			fn( array $repository_data ): Git_Repository => $this->create_git_repository( $repository_data ),
			$repositories_data
		);
	}

	/**
	 * @param array<string,string> $repository_data
	 */
	protected function create_git_repository( array $repository_data ): Git_Repository {
		$git_repository = $this->git_repository->getDeepClone();

		$git_repository->id           = string( $repository_data, 'id' );
		$git_repository->access_token = string( $repository_data, 'accessToken' );
		$git_repository->name         = string( $repository_data, 'name' );

		return $git_repository;
	}

	/**
	 * @return array<int, array{id:string,accessToken:string, name:string}>
	 */
	protected function get_git_repositories_data(): array {
		$git_repositories = array();

		foreach ( $this->settings->git_repositories as $git_repository ) {
			$git_repositories[] = array(
				'id'          => $git_repository->id,
				'accessToken' => $git_repository->access_token,
				'name'        => $git_repository->name,
			);
		}

		return $git_repositories;
	}
}
