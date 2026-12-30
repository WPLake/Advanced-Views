<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\State_Report;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\Usage_Report;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Tabs\Post_Selection_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Templates_Environment;

final class Plugin_Environment implements Actor {
	const STARTER_SELECTION_ID = 'card_6a479135a1a81';
	const STARTER_LAYOUT_ID    = 'view_6a47911f78eb0';

	protected const TRUE_TRANSIENT_VALUE = '1';

	private Templates_Environment $template_engines;
	private State_Report $state_report;
	private Usage_Report $usage_report;
	private Settings_Storage $settings;
	private Plugin_Meta $plugin_meta;
	private Post_Selection_Pre_Built_Tab $selections_pre_built_tab;
	private Cpt_Backup $cpt_backup;
	private Theme_Store $theme_store;
	/**
	 * @var Cpt_Settings_Storage[]
	 */
	private array $storages;

	/**
	 * @param Cpt_Settings_Storage[] $storages
	 */
	public function __construct(
		Templates_Environment $template_engines,
		State_Report $state_report,
		Usage_Report $usage_report,
		Settings_Storage $settings,
		Plugin_Meta $plugin_meta,
		Post_Selection_Pre_Built_Tab $selections_pre_built_tab,
		Cpt_Backup $cpt_backup,
		Theme_Store $theme_store,
		array $storages
	) {
		$this->template_engines         = $template_engines;
		$this->state_report             = $state_report;
		$this->usage_report             = $usage_report;
		$this->settings                 = $settings;
		$this->plugin_meta              = $plugin_meta;
		$this->selections_pre_built_tab = $selections_pre_built_tab;
		$this->cpt_backup               = $cpt_backup;
		$this->theme_store              = $theme_store;
		$this->storages                 = $storages;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		$slug = $this->plugin_meta->get_slug();

		register_activation_hook( $slug, array( $this, 'prepare_environment' ) );
		register_deactivation_hook( $slug, array( $this, 'clean_environment' ) );

		$this->process_transient_jobs();
	}

	public function prepare_environment(): void {
		$is_initial_setup = $this->set_initial_plugin_version();

		$this->template_engines->create_templates_dir();

		$this->state_report->plugin_activated();

		if ( $is_initial_setup ) {
			// we cannot listen to any hooks right here,
			// so have to setup transients - https://developer.wordpress.org/reference/functions/register_activation_hook/.
			Options_Storage::set_transient(
				Options_Storage::TRANSIENT_FIRST_INSTALLATION,
				self::TRUE_TRANSIENT_VALUE,
				WEEK_IN_SECONDS
			);
		}
	}

	public function clean_environment(): void {
		$this->state_report->plugin_deactivated();
		// un_schedule in any case, as could be scheduled before disabling the automatic reports.
		$this->usage_report->unschedule();

		$this->template_engines->remove_templates_dir();

		if ( self::is_data_deletion_requested() ) {
			$this->delete_data();
		}
	}

	public function delete_data(): void {
		foreach ( $this->storages as $storage ) {
			$storage->delete_all_items();
		}

		$this->cpt_backup->delete_all_backups();

		$this->remove_theme_folders();

		Options_Storage::delete_all_options();
		Options_Storage::delete_all_transients();
	}

	protected function remove_theme_folders(): void {
		if ( $this->theme_store->is_active() ) {
			$this->theme_store->remove_base_folder();
		}
	}

	protected function process_transient_jobs(): void {
		$transient_jobs = $this->get_transient_jobs();

		foreach ( $transient_jobs as $transient_name => $job ) {
			$transient_value = Options_Storage::get_transient( $transient_name );

			if ( self::TRUE_TRANSIENT_VALUE === $transient_value ) {
				$job();
			}
		}
	}

	/**
	 * @return array<string, callable():void>
	 */
	protected function get_transient_jobs(): array {
		return array(
			// the items' import needs the user functions and the field providers, not loaded yet at the plugin load time.
			Options_Storage::TRANSIENT_FIRST_INSTALLATION => fn() => $this->schedule_first_installation(),
		);
	}

	protected function schedule_first_installation(): void {
		add_action(
			'plugins_loaded',
			fn() => $this->finish_first_installation(),
			Field_Provider_Cluster::PLUGINS_LOADED_HOOK_PRIORITY + 1
		);
	}

	protected function finish_first_installation(): void {
		$this->prepare_first_installation();

		Options_Storage::delete_transient( Options_Storage::TRANSIENT_FIRST_INSTALLATION );
	}

	protected function prepare_first_installation(): void {
		// item is in the 'pre_built' folder.
		$this->selections_pre_built_tab->import_cpt_data_with_all_related_items( self::STARTER_SELECTION_ID );
	}

	/**
	 * Sets the plugin version in the database if there is no version there.
	 * Otherwise, we keep the db version as is, for the version migration code.
	 */
	protected function set_initial_plugin_version(): bool {
		$db_plugin_version   = $this->settings->get_version();
		$is_db_version_unset = 0 === strlen( $db_plugin_version );

		if ( $is_db_version_unset ) {
			$code_plugin_version = $this->plugin_meta->get_version();

			$site_url = get_site_url();

			$this->settings->set_version( $code_plugin_version );
			$this->settings->set_site_url( $site_url );
			$this->settings->save();

			return true;
		}

		return false;
	}

	protected static function is_data_deletion_requested(): bool {
		// do not check for a security token, as the deactivation plugin link contains it,
		// and WP already has checked it.

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$is_requested = key_exists( 'advanced-views-delete-data', $_GET ) &&
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'yes' === $_GET['advanced-views-delete-data'];

		return $is_requested;
	}
}
