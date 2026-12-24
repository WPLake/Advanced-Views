<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Settings;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\Twig\Twig_Template_Engine;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\PHP\PHP_Template_Engine;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\bool;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

class Settings_Storage implements Cpt_Theme_Settings {
	const QUERY_ARG_PAGE_DEV_MODE = 'avf_page-dev-mode';
	const LITE_EDITION            = 'lite_edition';
	const ACTIVATED_PRO_EDITION   = 'activated_pro_edition';


	private Options_Storage $options;

	/**
	 * @var array<string|int, mixed>
	 */
	protected array $settings;
	private string $version;
	private bool $is_dev_mode;
	private ?bool $is_page_dev_mode;
	/**
	 * @var array<int, array{id:string,accessToken:string, name:string}>
	 */
	private array $git_repositories;
	private bool $is_automatic_reports_disabled;
	private bool $is_automatic_reports_confirmed;
	private int $live_reload_interval_seconds;
	private int $live_reload_inactive_delay_seconds;
	private string $template_engine;
	private string $web_components_type;
	private string $classes_generation;
	private string $sass_template;
	private bool $is_cpt_admin_optimization_enabled;
	/**
	 * True for any installation made before the v4 fork (set by the 3.9.10 migration), false for new ones.
	 */
	private bool $is_collaborative_installation;
	/**
	 * Set while the user has the theme storage switched on, so it can be turned off automatically once the storage
	 * isn't available anymore. It doesn't tell whether the storage is active: the theme folder does.
	 */
	private bool $is_theme_storage_used;
	/**
	 * The edition the data is adjusted to, see Edition_Migrator.
	 */
	private string $edition;

	public function __construct( Options_Storage $options ) {
		$this->options = $options;

		$this->is_page_dev_mode = null;

		// load immediately, it's used everywhere.
		$this->load();
	}

	public static function get_page_dev_mode_manage_link( bool $is_activate ): string {
		if ( $is_activate ) {
			return add_query_arg(
				array( self::QUERY_ARG_PAGE_DEV_MODE => '1' )
			);
		}

		return remove_query_arg( self::QUERY_ARG_PAGE_DEV_MODE );
	}

	public function save(): void {
		$settings_values = $this->get_settings_values();
		$this->settings  = array_merge( $this->settings, $settings_values );

		$this->options->update_option( Options_Storage::OPTION_SETTINGS, $this->settings );
	}

	/**
	 * Reads the settings from the DB again, past the request cache, as a concurrent request may have changed them.
	 */
	public function reload(): void {
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( Options_Storage::OPTION_SETTINGS, 'options' );

		$this->load();
	}

	// setters / getters.

	public function set_version( string $version ): void {
		$this->version = $version;
	}

	public function get_version(): string {
		return $this->version;
	}

	public function set_template_engine( string $template_engine ): void {
		$this->template_engine = $template_engine;
	}

	public function get_template_engine(): string {
		return $this->template_engine;
	}

	public function get_controller_template_engine(): string {
		return PHP_Template_Engine::NAME;
	}

	public function set_web_components_type( string $web_components_type ): void {
		$this->web_components_type = $web_components_type;
	}

	public function get_web_component_type(): string {
		return $this->web_components_type;
	}

	public function set_classes_generation( string $classes_generation ): void {
		$this->classes_generation = $classes_generation;
	}

	public function get_classes_generation(): string {
		return $this->classes_generation;
	}

	/**
	 * @return  array<int, array{id:string, accessToken:string, name:string}>
	 */
	public function get_git_repositories(): array {
		return $this->git_repositories;
	}

	/**
	 * @return array{id:string, accessToken:string, name:string}
	 */
	public function get_git_repository_info_by_id( string $repository_id ): ?array {
		$git_repositories = $this->get_git_repositories();

		foreach ( $git_repositories as $git_repository ) {
			if ( $git_repository['id'] === $repository_id ) {
				return $git_repository;
			}
		}

		return null;
	}

	public function is_automatic_reports_disabled(): bool {
		return $this->is_automatic_reports_disabled;
	}

	public function is_automatic_reports_confirmed(): bool {
		return $this->is_automatic_reports_confirmed;
	}

	public function is_dev_mode(): bool {
		$is_page_dev_mode = $this->is_page_dev_mode();
		$is_enabled       = $this->is_dev_mode || $is_page_dev_mode;

		return $is_enabled;
	}

	public function is_page_dev_mode(): bool {
		if ( null === $this->is_page_dev_mode ) {
			$query_value = Query_Arguments::get_string_for_non_action( self::QUERY_ARG_PAGE_DEV_MODE );

			$this->is_page_dev_mode = strlen( $query_value ) > 0;
		}

		return $this->is_page_dev_mode;
	}

	public function set_is_dev_mode( bool $is_dev_mode ): void {
		$this->is_dev_mode = $is_dev_mode;
	}

	/**
	 * @param array<int, array{id:string, accessToken:string, name:string}> $git_repositories
	 */
	public function set_git_repositories( array $git_repositories ): void {
		$this->git_repositories = self::validate_git_repositories_array( $git_repositories );
	}

	public function set_is_automatic_reports_disabled( bool $is_automatic_reports_disabled ): void {
		$this->is_automatic_reports_disabled = $is_automatic_reports_disabled;
	}

	public function set_is_automatic_reports_confirmed( bool $is_automatic_reports_confirmed ): void {
		$this->is_automatic_reports_confirmed = $is_automatic_reports_confirmed;
	}

	public function is_cpt_admin_optimization_enabled(): bool {
		return $this->is_cpt_admin_optimization_enabled;
	}

	public function set_is_cpt_admin_optimization_enabled( bool $is_cpt_admin_optimization_enabled ): void {
		$this->is_cpt_admin_optimization_enabled = $is_cpt_admin_optimization_enabled;
	}

	public function is_collaborative_installation(): bool {
		return $this->is_collaborative_installation;
	}

	public function set_is_collaborative_installation( bool $is_collaborative_installation ): void {
		$this->is_collaborative_installation = $is_collaborative_installation;
	}

	public function is_theme_storage_used(): bool {
		return $this->is_theme_storage_used;
	}

	public function set_is_theme_storage_used( bool $is_theme_storage_used ): void {
		$this->is_theme_storage_used = $is_theme_storage_used;
	}

	public function get_edition(): string {
		return $this->edition;
	}

	public function set_edition( string $edition ): void {
		$this->edition = $edition;
	}

	public function get_sass_code(): string {
		return $this->sass_template;
	}

	public function set_sass_template( string $sass_template ): void {
		$this->sass_template = $sass_template;
	}

	public function get_live_reload_interval_seconds(): int {
		return $this->live_reload_interval_seconds;
	}

	public function set_live_reload_interval_seconds( int $live_reload_interval_seconds ): void {
		$this->live_reload_interval_seconds = $live_reload_interval_seconds;
	}

	public function get_live_reload_inactive_delay_seconds(): int {
		return $this->live_reload_inactive_delay_seconds;
	}

	public function set_live_reload_inactive_delay_seconds( int $live_reload_inactive_delay_seconds ): void {
		$this->live_reload_inactive_delay_seconds = $live_reload_inactive_delay_seconds;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_settings_values(): array {
		return array(
			'version'                        => $this->version,
			'isDevMode'                      => $this->is_dev_mode,
			'gitRepositories'                => $this->git_repositories,
			'isWithoutAutomaticReports'      => $this->is_automatic_reports_disabled,
			'isAutomaticReportsConfirmed'    => $this->is_automatic_reports_confirmed,
			'templateEngine'                 => $this->template_engine,
			'webComponentsType'              => $this->web_components_type,
			'classesGeneration'              => $this->classes_generation,
			'isCptAdminOptimizationEnabled'  => $this->is_cpt_admin_optimization_enabled,
			'sassTemplate'                   => $this->sass_template,
			'isCollaborativeInstallation'    => $this->is_collaborative_installation,
			'liveReloadIntervalSeconds'      => $this->live_reload_interval_seconds,
			'liveReloadInactiveDelaySeconds' => $this->live_reload_inactive_delay_seconds,
			'isThemeStorageUsed'             => $this->is_theme_storage_used,
			'edition'                        => $this->edition,
		);
	}

	protected function load(): void {
		$option_settings = $this->options->get_option( Options_Storage::OPTION_SETTINGS );
		$this->settings  = arr( $option_settings );

		$this->version                            = string( $this->settings, 'version' );
		$this->is_dev_mode                        = bool( $this->settings, 'isDevMode' );
		$this->is_automatic_reports_disabled      = bool( $this->settings, 'isWithoutAutomaticReports' );
		$this->is_automatic_reports_confirmed     = bool( $this->settings, 'isAutomaticReportsConfirmed' );
		$this->web_components_type                = string(
			$this->settings,
			'webComponentsType',
			Cpt_Settings::WEB_COMPONENT_CLASSIC
		);
		$this->template_engine                    = string(
			$this->settings,
			'templateEngine',
			Twig_Template_Engine::NAME
		);
		$this->classes_generation                 = string(
			$this->settings,
			'classesGeneration',
			Cpt_Settings::CLASS_GENERATION_BEM
		);
		$this->is_cpt_admin_optimization_enabled  = bool( $this->settings, 'isCptAdminOptimizationEnabled' );
		$this->sass_template                      = string( $this->settings, 'sassTemplate' );
		$this->is_collaborative_installation      = bool( $this->settings, 'isCollaborativeInstallation' );
		$this->live_reload_interval_seconds       = int(
			$this->settings,
			'liveReloadIntervalSeconds',
			5
		);
		$this->live_reload_inactive_delay_seconds = int(
			$this->settings,
			'liveReloadInactiveDelaySeconds',
			20
		);
		$this->is_theme_storage_used              = bool( $this->settings, 'isThemeStorageUsed' );
		$this->edition                            = string( $this->settings, 'edition' );

		$git_repositories       = arr( $this->settings, 'gitRepositories' );
		$this->git_repositories = self::validate_git_repositories_array( $git_repositories );
	}

	/**
	 * @param array<int|string, mixed> $git_repositories
	 *
	 * @return array<int, array{id:string,accessToken:string, name:string}>
	 */
	protected static function validate_git_repositories_array( array $git_repositories ): array {
		$valid_git_repositories = array();

		foreach ( $git_repositories as $git_repository ) {
			$valid_git_repository = self::create_git_repository( $git_repository );

			if ( is_array( $valid_git_repository ) ) {
				$valid_git_repositories[] = $valid_git_repository;
			}
		}

		return $valid_git_repositories;
	}

	/**
	 * @param mixed $git_repository
	 *
	 * @return array{id:string,accessToken:string, name:string}|null
	 */
	protected static function create_git_repository( $git_repository ): ?array {
		$is_valid = is_array( $git_repository ) &&
			key_exists( 'id', $git_repository ) &&
			key_exists( 'accessToken', $git_repository ) &&
			key_exists( 'name', $git_repository );

		if ( $is_valid ) {
			return array(
				'id'          => string( $git_repository, 'id' ),
				'accessToken' => string( $git_repository, 'accessToken' ),
				'name'        => string( $git_repository, 'name' ),
			);
		}

		return null;
	}
}
