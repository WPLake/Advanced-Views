<?php


declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Acf_Utils;
use Org\Wplake\Advanced_Views\Acf\Groups\Git_Repository;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Acf\Groups\Plugin_Settings;
use Org\Wplake\Advanced_Views\Plugin\Automated_Reports\State_Report;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;
use WP_Screen;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

final class Settings_Page extends Loggable_Actor implements Actor {

	const SLUG = 'avf-settings';
	/**
	 * @var array<string,mixed>
	 */
	private array $values;
	private Plugin_Settings $settings;
	private Settings_Storage $settings_storage;
	private Layout_Settings_Storage $layouts_settings_storage;
	private Theme_Storage_Switcher $theme_storage_switcher;
	private string $saved_message;
	private Git_Repository $git_repository;
	private State_Report $state_report;
	private Engines_Storage $engines_storage;

	public function __construct(
		Logger $logger,
		Plugin_Settings $settings,
		Settings_Storage $settings_storage,
		Layout_Settings_Storage $layouts_settings_storage,
		Theme_Storage_Switcher $theme_storage_switcher,
		Git_Repository $git_repository,
		State_Report $state_report,
		Engines_Storage $engines_storage
	) {
		parent::__construct( $logger );

		$this->values                           = array();
		$this->settings                         = $settings;
		$this->settings_storage                 = $settings_storage;
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->theme_storage_switcher           = $theme_storage_switcher;
		$this->saved_message                    = '';
		$this->git_repository                   = $git_repository->getDeepClone();
		$this->state_report                     = $state_report;
		$this->engines_storage                  = $engines_storage;
	}


	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// init, not acf/init, as the method uses 'get_edit_post_link' which will be available only since this hook
		// (because we sign up the CPTs in this hook).
		self::add_action( 'init', array( $this, 'add_page' ) );
		self::add_action( 'acf/save_post', array( $this, 'maybe_catch_values' ) );
		// priority 20, as it's after the ACF's save_post hook.
		self::add_action(
			'acf/save_post',
			array( $this, 'maybe_process' ),
			20
		);
		self::add_action( 'acf/input/admin_head', array( $this, 'maybe_inject_values' ) );

		$choices_callbacks = array(
			Plugin_Settings::FIELD_TEMPLATE_ENGINE =>
				fn() => $this->engines_storage->get_choices(),
		);

		Acf_Utils::bind_field_choices( Plugin_Settings::class, $choices_callbacks );
	}

	public function add_page(): void {
		// do not use 'acf_add_options_page', as the global options-related functions may be unavailable
		// (in case of the manual include).
		if ( function_exists( 'acf_options_page' ) ) {
			$this->register_options_page();
		}
	}

	/**
	 * @param mixed $post_id
	 */
	public function maybe_catch_values( $post_id ): void {
		if ( self::is_my_source( $post_id ) ) {
			$this->catch_values();
		}
	}

	public function maybe_inject_values(): void {
		if ( self::is_my_source( 'options' ) ) {
			$this->inject_values();
		}
	}

	/**
	 * @param mixed $post_id
	 *
	 * @throws Exception
	 */
	public function maybe_process( $post_id ): void {
		$is_my_source = self::is_my_source( $post_id );
		$values_count = count( $this->values );
		$is_submitted = $is_my_source && $values_count > 0;

		if ( $is_submitted ) {
			$this->process_values();
		}
	}

	protected function register_options_page(): void {
		$cpt_name        = Hard_Layout_Cpt::cpt_name();
		$updated_message = $this->get_updated_message();
		$page_args       = array(
			'slug'            => self::SLUG,
			'page_title'      => __( 'Plugin Settings', 'acf-views' ),
			'menu_title'      => __( 'Settings', 'acf-views' ),
			'parent_slug'     => sprintf( 'edit.php?post_type=%s', $cpt_name ),
			'position'        => 2,
			'update_button'   => __( 'Save changes', 'acf-views' ),
			'updated_message' => $updated_message,
		);

		acf_options_page()
			->add_page( $page_args );
	}

	protected function get_updated_message(): string {
		$result_message = Query_Arguments::get_string_for_non_action( 'resultMessage' );
		$is_filled      = strlen( $result_message ) > 0;

		return $is_filled ?
			$result_message :
			__( 'Settings successfully updated.', 'acf-views' );
	}

	protected function catch_values(): void {
		$catch_value = function ( $is_updated, $value, $post_id, array $field ): bool {
			// extra check, as probably it's about another post.
			if ( self::is_my_source( $post_id ) ) {
				$this->catch_value( $value, $field );

				// avoid saving to the postmeta.
				return true;
			}

			return $is_updated;
		};

		self::add_filter(
			'acf/pre_update_value',
			$catch_value,
			10,
			4
		);
	}

	/**
	 * @param mixed $value
	 * @param array<string,mixed> $field
	 */
	protected function catch_value( $value, array $field ): void {
		$field_name = string( $field, 'name' );
		$git_field  = Plugin_Settings::getAcfFieldName( Plugin_Settings::FIELD_GIT_REPOSITORIES );

		// don't check simply 'is_array(value)' as not every array is a repeater
		// also check to make sure it's array (can be empty string).
		$is_repeater = $git_field === $field_name &&
			is_array( $value );

		// convert repeater format.
		$this->values[ $field_name ] = $is_repeater ?
			Group::convertRepeaterFieldValues( $field_name, $value ) :
			$value;
	}

	protected function inject_values(): void {
		$acf_field_values = $this->get_acf_field_values();

		$load_value = function ( $value, $post_id, $field ) use ( $acf_field_values ) {
			// extra check, as probably it's about another post.
			$is_my_source = self::is_my_source( $post_id );
			$field_name   = string( $field, 'name' );
			$is_injected  = $is_my_source && key_exists( $field_name, $acf_field_values );

			return $is_injected ?
				$acf_field_values[ $field_name ] :
				$value;
		};

		self::add_filter(
			'acf/pre_load_value',
			$load_value,
			10,
			3
		);
	}

	/**
	 * @throws Exception
	 */
	protected function process_values(): void {
		$this->settings->load(
			false,
			'',
			$this->values
		);

		// resolve before the storage is updated.
		$is_do_not_track_request_needed = $this->is_do_not_track_request_needed();

		$this->update_settings_storage();

		// send only after the setting is updated.
		if ( $is_do_not_track_request_needed ) {
			$this->state_report->send_do_not_track_request();
		}

		if ( $this->theme_storage_switcher->is_available() ) {
			$this->switch_fs_storage();
		}

		$this->settings_storage->save();

		$is_message_filled = strlen( $this->saved_message ) > 0;

		if ( $is_message_filled ) {
			$this->redirect_with_message();
		}
	}

	protected function is_do_not_track_request_needed(): bool {
		$was_disabled = $this->settings_storage->is_automatic_reports_disabled();
		$is_needed    = ! $was_disabled && $this->settings->is_automatic_reports_disabled;

		return $is_needed;
	}

	protected function update_settings_storage(): void {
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

	protected function redirect_with_message(): void {
		$query_args   = array(
			'message'       => 1,
			'resultMessage' => $this->saved_message,
		);
		$redirect_url = add_query_arg( $query_args );

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_acf_field_values(): array {
		$acf_field_values = array();
		$field_values     = $this->get_field_values();

		foreach ( $field_values as $field_name => $value ) {
			$acf_field_name = Plugin_Settings::getAcfFieldName( $field_name );

			$acf_field_values[ $acf_field_name ] = $value;
		}

		return $acf_field_values;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_field_values(): array {
		$is_fs_active = $this->layouts_settings_storage->get_file_system()
			->is_active();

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
		$values     = $this->settings->getFieldValues();
		$value      = $values[ $field_name ] ?? array();

		$value = is_array( $value ) ?
			Group::convertRepeaterFieldValues(
				$field_name,
				$value,
				false
			) :
			array();

		$this->settings->git_repositories = array();

		return $value;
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

	protected function switch_fs_storage(): void {
		$is_requested = $this->settings->is_file_system_storage;
		$is_active    = $this->layouts_settings_storage->get_file_system()
			->is_active();

		$is_activation   = $is_requested && ! $is_active;
		$is_deactivation = ! $is_requested && $is_active;

		if ( $is_activation ) {
			$this->activate_fs_storage();
		}

		if ( $is_deactivation ) {
			$this->deactivate_fs_storage();
		}
	}

	protected function activate_fs_storage(): void {
		if ( $this->theme_storage_switcher->activate() ) {
			return;
		}

		$this->saved_message = __(
			'Fail to activate the theme storage. Check your FS permissions.',
			'acf-views'
		);
	}

	protected function deactivate_fs_storage(): void {
		if ( $this->theme_storage_switcher->deactivate() ) {
			return;
		}

		$this->saved_message = __(
			'Fail to deactivate the theme storage. Check your FS permissions.',
			'acf-views'
		);
	}

	/**
	 * @param mixed $post_id
	 */
	protected static function is_my_source( $post_id ): bool {
		$screen          = get_current_screen();
		$cpt_name        = Hard_Layout_Cpt::cpt_name();
		$settings_screen = sprintf(
			'%s_page_%s',
			$cpt_name,
			self::SLUG
		);

		$is_my_source = $screen instanceof WP_Screen &&
			$settings_screen === $screen->id &&
			'options' === $post_id;

		return $is_my_source;
	}
}
