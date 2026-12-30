<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Groups;

use Exception;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Settings\Page\Settings_Page;

defined( 'ABSPATH' ) || exit;

final class Plugin_Settings extends Group {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'settings-data';

	const FIELD_IS_DEV_MODE                        = 'is_dev_mode';
	const FIELD_LIVE_RELOAD_INTERVAL_SECONDS       = 'live_reload_interval_seconds';
	const FIELD_LIVE_RELOAD_INACTIVE_DELAY_SECONDS = 'live_reload_inactive_delay_seconds';
	const FIELD_IS_FILE_SYSTEM_STORAGE             = 'is_file_system_storage';
	const FIELD_IS_AUTOMATIC_REPORTS_DISABLED      = 'is_automatic_reports_disabled';
	const FIELD_GIT_REPOSITORIES                   = 'git_repositories';
	const FIELD_TEMPLATE_ENGINE                    = 'template_engine';
	const FIELD_WEB_COMPONENTS_TYPE                = 'web_components_type';
	const FIELD_CLASSES_GENERATION                 = 'classes_generation';
	const FIELD_SASS_TEMPLATE                      = 'sass_template';
	const FIELD_IS_CPT_ADMIN_OPTIMIZATION_ENABLED  = 'is_cpt_admin_optimization_enabled';

	/**
	 * @a-type tab
	 * @label General
	 */
	public bool $general;
	/**
	 * @label Development Mode
	 * @instructions Enable to show quick access links on the front, make error messages more detailed and write debug entries to the log. Applies only to users who can manage the plugin. <br> To enable it for a single page, use the "Enable on-page Dev Mode" item in the admin bar.
	 */
	public bool $is_dev_mode;
	/**
	 * @label Theme Storage
	 * @instructions Enable to store Layout and Post Selection data inside the child theme folder (instead of the database). Switching it on or off moves the existing data. <br> This allows you to edit files using your favourite editor (IDE), and do version control with auto sync. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/file-system-storage'>Read more</a> <br> Important: you should use a <a target='_blank' href='https://developer.wordpress.org/themes/advanced-topics/child-themes/'>child theme</a>, otherwise automatic theme updates will erase the data.
	 * @a-pro The field must be not required or have default value!
	 */
	public bool $is_file_system_storage;

	/**
	 * @label Disable Automatic Reports
	 * @instructions Tick to stop sending automatic error and usage reports to the developers. They enable faster issue resolution and plugin improvement, and don't include any private or sensitive information. <br> Note: In Advanced Views Pro, the license key/domain pair is always sent, regardless of this setting.
	 */
	public bool $is_automatic_reports_disabled;
	/**
	 * @a-type tab
	 * @label Layout Defaults
	 */
	public bool $defaults;

	/**
	 * @a-type select
	 * @label Template Engine
	 * @instructions Default <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/smart-templates'>template engine</a> for new Layouts. Existing Layouts aren't affected. Default: Twig.
	 */
	public string $template_engine;

	/**
	 * @a-type select
	 * @label Web Components Type
	 * @instructions Default web component type for new Layouts. Existing Layouts aren't affected. Default: Classic.
	 * @choices {"classic":"Classic (no CSS isolation)","shadow_root_template":"Declarative Shadow DOM (CSS isolated, server-side)","shadow_dom":"JS Shadow DOM (CSS isolated, client-side)","none":"None"}
	 */
	public string $web_components_type;
	/**
	 * @a-type select
	 * @label Classes Generation
	 * @instructions Default classes generation in the Default Template of new Layouts. Existing Layouts aren't affected. Default: BEM.
	 * @choices {"bem":"BEM style","none":"None"}
	 */
	public string $classes_generation;
	/**
	 * @label Sass Template (for Theme Storage)
	 * @instructions Default content of the 'style.scss' file for new Layouts, useful e.g. when <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/file-system-storage/advanced-usage'>Tailwind is in use</a>. Existing Layouts aren't affected. <br> If empty, 'style.scss' isn't created. Applies only when Theme Storage is enabled.
	 * @a-type textarea
	 * @a-pro The field must be not required or have default value!
	 */
	public string $sass_template;

	/**
	 * @a-type tab
	 * @label Cross-installation Repositories
	 * @a-pro The field must be not required or have default value!
	 */
	public bool $git_repositories_tab;

	/**
	 * @var Git_Repository[]
	 * @item \Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Git_Repository
	 * @label Git Repositories
	 * @instructions Save Layouts and Post Selections to your GitLab repository to build your own library and reuse them on other websites. <br> Atm only GitLab is supported. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/workflow/cross-installation-components'>Read more</a>
	 * @button_label Add Repository
	 * @a-no-tab 1
	 * @layout block
	 */
	public array $git_repositories;

	/**
	 * @a-type tab
	 * @label Editing Experience
	 */
	public bool $performance;
	/**
	 * @label Live Reload Interval (in Seconds)
	 * @instructions Controls how often refresh requests are sent while on-page Live Reload is active. <br> Enable it with the "Enable on-page Live Reload" item in the admin bar (users who can manage the plugin only). <br> A smaller number means faster updates, but increases server load. <br> Default: 5.
	 */
	public int $live_reload_interval_seconds;
	/**
	 * @label Live Reload Inactive Delay (in Seconds)
	 * @instructions Controls how long, with no mouse movement, before on-page Live Reload pauses; moving the mouse resumes it. <br> A smaller number reduces server load, but you'll wait for a refresh after returning. <br> Not applied on mobile, where reloading never pauses. <br> Default: 20.
	 */
	public int $live_reload_inactive_delay_seconds;
	/**
	 * @label Optimize Edit Screen Performance
	 * @instructions Enable to improve loading speed by removing third-party scripts and styles (other plugins, the theme) from the Layout and Post Selection edit screens. <br> Note: This can significantly reduce load times on plugin-heavy sites. However, with some themes, it may cause layout issues on these screens. If the editor takes too long to load, the screen shows a notice linking back to this setting.
	 */
	public bool $is_cpt_admin_optimization_enabled;

	/**
	 * @return array<int,string[]>
	 */
	protected static function getLocationRules(): array {
		return array(
			array(
				'options_page == ' . Settings_Page::SLUG,
			),
		);
	}

	/**
	 * @return array<string|int,mixed>
	 * @throws Exception
	 */
	public static function getGroupInfo(): array {
		$group_info = parent::getGroupInfo();

		$overrides  = array(
			'title' => __( 'Settings', 'acf-views' ),
			'style' => 'seamless',
		);

		return array_merge( $group_info, $overrides );
	}
}
