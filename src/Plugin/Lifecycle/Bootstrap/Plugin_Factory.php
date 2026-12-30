<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Lifecycle\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\State_Report;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\Usage_Report;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Error_Recorder;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Log_Writer;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Translations;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage\Links_File_Refresher;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Item_Refresher;
use Org\Wplake\Advanced_Views\Plugin\Utils\Cache_Flusher;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Tabs\Post_Selection_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Templates_Environment;

final class Plugin_Factory extends Factory_Base {
	public static function error_recorder(): Error_Recorder {
		$uploads_folder = Plugin::uploads_folder();
		$log_writer     = new Log_Writer();

		return new Error_Recorder( $uploads_folder, $log_writer );
	}

	public function logger(): Logger {
		$uploads_folder   = Plugin::uploads_folder();
		$settings_storage = $this->resolve( Settings_Storage::class );
		$log_writer       = new Log_Writer();

		return new Logger(
			$uploads_folder,
			$settings_storage,
			$log_writer
		);
	}

	public function plugin(): Plugin {
		$options_storage = $this->resolve( Options_Storage::class );
		$html_renderer   = $this->resolve( Html_Renderer::class );

		return new Plugin( $options_storage, $html_renderer );
	}

	public function cache_flusher(): Cache_Flusher {
		$logger         = $this->resolve( Logger::class );
		$cache_cleaners = self::cache_cleaners();

		return new Cache_Flusher( $logger, $cache_cleaners );
	}

	public function usage_report(): Usage_Report {
		$logger            = $this->resolve( Logger::class );
		$plugin            = $this->resolve( Plugin::class );
		$plugin_meta       = $this->resolve( Plugin_Meta::class );
		$settings_storage  = $this->resolve( Settings_Storage::class );
		$state_report      = $this->resolve( State_Report::class );
		$settings_storages = $this->settings_storages();
		$html_renderer     = $this->resolve( Html_Renderer::class );
		$error_recorder    = $this->resolve( Error_Recorder::class );

		return new Usage_Report(
			$logger,
			$plugin,
			$plugin_meta,
			$settings_storage,
			$state_report,
			$settings_storages,
			$html_renderer,
			$error_recorder
		);
	}

	public function plugin_translations(): Plugin_Translations {
		$plugin_meta         = $this->resolve( Plugin_Meta::class );
		$lang_relative_paths = array( 'acf-views' => 'lang' );

		return new Plugin_Translations( $plugin_meta, $lang_relative_paths );
	}

	public function links_file_refresher(): Links_File_Refresher {
		$settings_storage = $this->resolve( Settings_Storage::class );
		$item_refresher   = $this->resolve( Item_Refresher::class );
		$storages         = $this->settings_storages();

		return new Links_File_Refresher(
			$settings_storage,
			$item_refresher,
			$storages
		);
	}

	public function plugin_environment(): Plugin_Environment {
		$storages = $this->settings_storages();

		$templates_environment    = $this->resolve( Templates_Environment::class );
		$state_report             = $this->resolve( State_Report::class );
		$usage_report             = $this->resolve( Usage_Report::class );
		$settings_storage         = $this->resolve( Settings_Storage::class );
		$plugin_meta              = $this->resolve( Plugin_Meta::class );
		$selections_pre_built_tab = $this->resolve( Post_Selection_Pre_Built_Tab::class );
		$cpt_backup               = $this->resolve( Cpt_Backup::class );
		$theme_store              = $this->resolve( Theme_Store::class );

		return new Plugin_Environment(
			$templates_environment,
			$state_report,
			$usage_report,
			$settings_storage,
			$plugin_meta,
			$selections_pre_built_tab,
			$cpt_backup,
			$theme_store,
			$storages
		);
	}

	/**
	 * @return array{Layout_Settings_Storage,Selection_Settings_Storage}
	 */
	protected function settings_storages(): array {
		return array(
			$this->resolve( Layout_Settings_Storage::class ),
			$this->resolve( Selection_Settings_Storage::class ),
		);
	}

	/**
	 * @return array<string, callable():boolean>
	 */
	protected static function cache_cleaners(): array {
		$cache_cleaners = array(
			// Redis - upgrades may have had direct DB changes.
			'wpdb' => 'wp_cache_flush',
		);

		// Opcache - upgrades may have had FS changes (e.g. theme template updates).
		if ( function_exists( 'opcache_reset' ) ) {
			$cache_cleaners['opcache'] = 'opcache_reset';
		}

		return $cache_cleaners;
	}
}
