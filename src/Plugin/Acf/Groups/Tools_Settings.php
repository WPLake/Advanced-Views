<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Groups;

use Exception;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Tools_Page;

defined( 'ABSPATH' ) || exit;

class Tools_Settings extends Group {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'tools-data';

	const FIELD_EXPORT_VIEWS = 'export_views';
	const FIELD_EXPORT_CARDS = 'export_cards';
	const FIELD_DUMP_VIEWS   = 'dump_views';
	const FIELD_DUMP_CARDS   = 'dump_cards';
	const FIELD_ERROR_LOGS   = 'error_logs';
	const FIELD_DOWNLOAD_BACKUP_VERSION = 'download_backup_version';
	const FIELD_LOGS         = 'logs';

	/**
	 * @a-type tab
	 * @label Export
	 */
	public bool $export;
	/**
	 * @a-type message
	 * @message Note: Related Fields and their Field Groups aren't included.
	 */
	public string $export_message;
	/**
	 * @a-type true_false
	 * @label Export All Layouts
	 */
	public bool $is_export_all_views;
	/**
	 * @a-type true_false
	 * @label Export All Post Selections
	 */
	public bool $is_export_all_cards;

	/**
	 * @a-type checkbox
	 * @multiple 1
	 * @label Export Specific Layouts
	 * @instructions Select Layouts to be exported
	 * @conditional_logic [[{"field": "local_acf_views_tools-data__is-export-all-views","operator": "!=","value": "1"}]]
	 * @var string[]
	 */
	public array $export_views;

	/**
	 * @a-type checkbox
	 * @multiple 1
	 * @label Export Specific Post Selections
	 * @instructions Select Post Selections to be exported
	 * @conditional_logic [[{"field": "local_acf_views_tools-data__is-export-all-cards","operator": "!=","value": "1"}]]
	 * @var string[]
	 */
	public array $export_cards;

	/**
	 * @a-type tab
	 * @label Import
	 */
	public bool $import;

	/**
	 * @a-type message
	 * @message Important! First import the related Fields and Field Groups of the third-party plugin (e.g., ACF → Tools), then come back and import your Layouts and Post Selections here.
	 */
	public string $import_message;

	/**
	 * @a-type file
	 * @return_format id
	 * @mime_types .txt
	 * @label Select a File to Import
	 * @instructions Use the .txt file exported from this page. Note: existing Layouts and Post Selections with the same unique IDs are overwritten.
	 */
	public int $import_file;

	/**
	 * @a-type tab
	 * @label Version Migration
	 */
	public bool $version_migration_tab;
	/**
	 * @label Upgrade from Version
	 * @instructions If the automatic version migration was interrupted, enter your previous Advanced Views version number here (e.g., 3.8.0) and press 'Apply the Action'. <br> The migrations released after that version will re-run on the next page load. The version can't be higher than the current one.
	 */
	public string $upgrade_from_version;
	/**
	 * @a-type true_false
	 * @ui 1
	 * @label Backup Current Version
	 * @instructions Turn this on and click 'Apply the Action' to back up all Layouts and Post Selections as they are now. <br> An existing backup of the current version is replaced. The new backup appears in the 'Download Version Backup' list below.
	 */
	public bool $is_backup_current_version;
	/**
	 * @a-type select
	 * @allow_null 1
	 * @label Download Version Backup
	 * @instructions A backup of all Layouts and Post Selections is made automatically before each version migration, and the latest ones are kept. <br> Select a version and press 'Apply the Action' to download the data as it was before that upgrade. The file can be imported on the Import tab.
	 */
	public string $download_backup_version;

	/**
	 * @a-type tab
	 * @label Debugging
	 */
	public bool $debugging_tab;
	/**
	 * @a-type true_false
	 * @ui 1
	 * @label Flush Caches
	 * @instructions Flushes the site's object cache (e.g., Redis) and PHP OPcache, including plugin-related cache.
	 */
	public bool $should_flush_caches;
	/**
	 * @a-type true_false
	 * @ui 1
	 * @label Generate Debug Dump
	 * @instructions Turn this on and click 'Apply the Action' to download the file. <br> The logs below and other information about your server environment will be included. Send this to Advanced Views Support on request.
	 */
	public bool $is_generate_installation_dump;
	/**
	 * @a-type checkbox
	 * @multiple 1
	 * @label Layouts to Include in the Dump
	 * @instructions Select the Layout items related to your issue to include them in the debug dump.
	 * @conditional_logic [[{"field": "local_acf_views_tools-data__is-generate-installation-dump","operator": "==","value": "1"}]]
	 * @var string[]
	 */
	public array $dump_views;

	/**
	 * @a-type checkbox
	 * @multiple 1
	 * @label Post Selections to Include in the Dump
	 * @instructions Select the Post Selection items related to your issue to include them in the debug dump.
	 * @conditional_logic [[{"field": "local_acf_views_tools-data__is-generate-installation-dump","operator": "==","value": "1"}]]
	 * @var string[]
	 */
	public array $dump_cards;
	/**
	 * @a-type textarea
	 * @rows 16
	 * @label Error Logs
	 * @instructions Contains PHP warnings and errors related to the plugin. The error logs are deleted upon plugin upgrade or deactivation.
	 */
	public string $error_logs;
	/**
	 * @a-type textarea
	 * @rows 16
	 * @label Internal Logs
	 * @instructions Contains the plugin's info, warning and debug messages. <br> Debug messages are recorded only when the development mode is enabled in <a target='_blank' href='/wp-admin/edit.php?post_type=acf_views&page=acf-views-settings'>the settings</a>. <br> Deleted upon plugin deactivation.
	 */
	public string $logs;

	/**
	 * @return array<int,string[]>
	 */
	protected static function getLocationRules(): array {
		return array(
			array(
				'options_page == ' . Tools_Page::SLUG,
			),
		);
	}

	/**
	 * @return array<string|int,mixed>
	 * @throws Exception
	 */
	public static function getGroupInfo(): array {
		$group_info = parent::getGroupInfo();

		// remove label for the 'message'.
		if ( key_exists( 'fields', $group_info ) &&
			is_array( $group_info['fields'] ) ) {
			if ( isset( $group_info['fields'][1] ) &&
				is_array( $group_info['fields'][1] ) ) {
				unset( $group_info['fields'][1]['label'] );
			}

			if ( isset( $group_info['fields'][7] ) &&
				is_array( $group_info['fields'][7] ) ) {
				unset( $group_info['fields'][7]['label'] );
			}
		}

		return array_merge(
			$group_info,
			array(
				'title' => __( 'Tools', 'acf-views' ),
				'style' => 'seamless',
			)
		);
	}
}
