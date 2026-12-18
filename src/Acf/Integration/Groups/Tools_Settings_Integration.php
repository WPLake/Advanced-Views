<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Acf\Integration\Groups;

use Org\Wplake\Advanced_Views\Acf\Acf_Utils;
use Org\Wplake\Advanced_Views\Acf\Groups\Tools_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

defined( 'ABSPATH' ) || exit;

class Tools_Settings_Integration extends Acf_Integration_Base {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	private Cpt_Backup $cpt_backup;

	public function __construct(
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Cpt_Backup $cpt_backup
	) {
		parent::__construct( '' );

		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->cpt_backup                       = $cpt_backup;
	}

	/**
	 * @return array<string,callable(): array<string,string>>
	 */
	protected function get_choices_callbacks(): array {
		return array(
			Tools_Settings::FIELD_EXPORT_VIEWS =>
				fn() => $this->layouts_settings_storage->get_unique_id_with_name_items_list(),
			Tools_Settings::FIELD_EXPORT_CARDS =>
				fn() => $this->post_selections_settings_storage->get_unique_id_with_name_items_list(),
			Tools_Settings::FIELD_DUMP_VIEWS   =>
				fn() => $this->layouts_settings_storage->get_unique_id_with_name_items_list(),
			Tools_Settings::FIELD_DUMP_CARDS   =>
				fn() => $this->post_selections_settings_storage->get_unique_id_with_name_items_list(),
			Tools_Settings::FIELD_DOWNLOAD_BACKUP_VERSION =>
				fn() => $this->get_backup_version_choices(),
		);
	}

	protected function set_field_choices(): void {
		$choices_callbacks = $this->get_choices_callbacks();

		Acf_Utils::bind_field_choices( Tools_Settings::class, $choices_callbacks );
	}

	/**
	 * @return array<string,string> version => 'version (date)'
	 */
	protected function get_backup_version_choices(): array {
		$choices = array();

		foreach ( $this->cpt_backup->get_version_dates() as $version => $date ) {
			$choices[ $version ] = sprintf( '%s (%s)', $version, $date );
		}

		return $choices;
	}
}
