<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Groups\Tools_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Exporter;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Importer;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Version_Backuper;
use Org\Wplake\Advanced_Views\Compatibility\Migration\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Tools\Debug_Dump_Creator;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Cache_Flusher;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Filesystem_Base;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Tools_Page extends Actor_Base implements Actor {

	const SLUG = 'avf-tools';
	/**
	 * @var array<string,mixed>
	 */
	private array $values;
	private Tools_Settings $tools_settings;
	private Plugin_Meta $plugin_meta;
	private Logger $logger;
	private Debug_Dump_Creator $debug_dump_creator;
	/**
	 * @var array<int|string,mixed>
	 */
	private array $export_data;
	private bool $is_import_successful;
	private string $import_result_message;
	private ?WP_Filesystem_Base $wp_filesystem_base;
	private Layout_Cpt $layouts_cpt;
	private Selection_Cpt $post_selections_cpt;
	private Settings_Storage $settings;
	private Cache_Flusher $cache_flusher;
	private Backup_Exporter $exporter;
	private Backup_Importer $importer;
	private Cpt_Backup $cpt_backup;
	private Version_Backuper $version_backuper;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Tools_Settings $tools_settings,
		Plugin_Meta $plugin_meta,
		Logger $logger,
		Debug_Dump_Creator $debug_dump_creator,
		Layout_Cpt $layouts_cpt,
		Selection_Cpt $post_selections_cpt,
		Settings_Storage $settings,
		Cache_Flusher $cache_flusher,
		Html_Renderer $html_renderer,
		Backup_Exporter $exporter,
		Backup_Importer $importer,
		Cpt_Backup $cpt_backup,
		Version_Backuper $version_backuper
	) {
		$this->tools_settings                   = $tools_settings;
		$this->plugin_meta                      = $plugin_meta;
		$this->logger                           = $logger;
		$this->debug_dump_creator               = $debug_dump_creator;
		$this->layouts_cpt                      = $layouts_cpt;
		$this->post_selections_cpt              = $post_selections_cpt;
		$this->settings                         = $settings;
		$this->cache_flusher                    = $cache_flusher;
		$this->exporter                         = $exporter;
		$this->importer                         = $importer;
		$this->cpt_backup                       = $cpt_backup;
		$this->version_backuper                 = $version_backuper;

		$this->values                = array();
		$this->export_data           = array();
		$this->is_import_successful  = false;
		$this->import_result_message = '';
		$this->wp_filesystem_base    = null;
		$this->html_renderer         = $html_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// init, not acf/init, as the method uses 'get_edit_post_link' which will be available only since this hook
		// (because we sign up the CPTs in this hook).
		self::add_action( 'init', array( $this, 'add_page' ) );
		self::add_action( 'acf/input/admin_head', array( $this, 'maybe_inject_values' ) );
		self::add_action( 'acf/save_post', array( $this, 'maybe_catch_values' ) );
		// priority 20, as it's after the ACF's save_post hook.
		self::add_action( 'acf/save_post', array( $this, 'maybe_process' ), 20 );
		// priority 30, after the process action.
		self::add_action( 'acf/save_post', array( $this, 'maybe_echo_export_file' ), 30 );
	}

	public function maybe_inject_values(): void {
		$inject_value = function ( $value, $post_id, $field ) {
			// extra check, as probably it's about another post.
			if ( $this->is_my_source( $post_id ) ) {
				return $this->get_log_value( string( $field, 'name' ) );
			}

			return $value;
		};

		self::add_filter(
			'acf/pre_load_value',
			$inject_value,
			10,
			3
		);
	}

	/**
	 * @param mixed $post_id
	 */
	public function maybe_echo_export_file( $post_id ): void {
		$is_export_ready = $this->is_my_source( $post_id ) &&
							count( $this->export_data ) > 0;

		if ( $is_export_ready ) {
			$this->echo_export_file();
		}
	}

	public function add_page(): void {
		// do not use 'acf_add_options_page', as the global options-related functions may be unavailable
		// (in case of the manual include).
		if ( function_exists( 'acf_options_page' ) ) {
			$this->register_page();
		}
	}

	/**
	 * @param mixed $post_id
	 */
	public function maybe_catch_values( $post_id ): void {
		$catch_value = function ( $is_updated, $value, $post_id, array $field ): bool {
			// extra check, as probably it's about another post.
			if ( $this->is_my_source( $post_id ) ) {
				$field_name = string( $field, 'name' );

				$this->values[ $field_name ] = $value;

				// avoid saving to the postmeta.
				return true;
			}

			return $is_updated;
		};

		if ( $this->is_my_source( $post_id ) ) {
			self::add_filter(
				'acf/pre_update_value',
				$catch_value,
				10,
				4
			);
		}
	}

	/**
	 * @param mixed $post_id
	 *
	 * @throws Exception
	 */
	public function maybe_process( $post_id ): void {
		$is_processable = $this->is_my_source( $post_id ) &&
							count( $this->values ) > 0;

		if ( $is_processable ) {
			$this->process_action();
		}
	}

	protected function get_wp_filesystem(): WP_Filesystem_Base {
		if ( null === $this->wp_filesystem_base ) {
			$this->wp_filesystem_base = WP_Filesystem_Factory::get_wp_filesystem();
		}

		return $this->wp_filesystem_base;
	}

	/**
	 * @param mixed $post_id
	 */
	protected function is_my_source( $post_id ): bool {
		$screen = get_current_screen();

		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();
		$tools_screen    = sprintf( '%s_page_%s', $layout_cpt_name, self::SLUG );
		$is_tools_screen = is_object( $screen ) && $tools_screen === $screen->id;

		return $is_tools_screen && 'options' === $post_id;
	}

	protected function export(): void {
		$layout_slugs    = self::get_export_slugs(
			$this->tools_settings->is_export_all_views,
			$this->tools_settings->export_views
		);
		$selection_slugs = self::get_export_slugs(
			$this->tools_settings->is_export_all_cards,
			$this->tools_settings->export_cards
		);

		$json    = $this->exporter->export( $layout_slugs, $selection_slugs );
		$decoded = json_decode( $json, true );

		$this->export_data = arr( $decoded );
	}

	protected function backup_current_version(): void {
		$this->version_backuper->rewrite_version_backup( $this->plugin_meta->get_version() );
	}

	protected function download_backup(): void {
		$json    = $this->cpt_backup->get_backup_content( $this->tools_settings->download_backup_version );
		$decoded = json_decode( $json ?? '', true );

		$this->export_data = arr( $decoded );
	}

	protected function get_log_value( string $field_name ): string {
		$logs_field_name       = Tools_Settings::getAcfFieldName( Tools_Settings::FIELD_LOGS );
		$error_logs_field_name = Tools_Settings::getAcfFieldName( Tools_Settings::FIELD_ERROR_LOGS );

		$getters = array(
			$logs_field_name       => fn() => $this->logger->get_logs(),
			$error_logs_field_name => fn() => $this->logger->get_error_logs(),
		);

		if ( key_exists( $field_name, $getters ) ) {
			return $getters[ $field_name ]();
		}

		return '';
	}

	protected function echo_export_file(): void {
		$ids          = array_keys( $this->export_data );
		$views_count  = self::count_ids_by_prefix( $ids, Layout_Settings::UNIQUE_ID_PREFIX );
		$cards_count  = self::count_ids_by_prefix( $ids, Post_Selection_Settings::UNIQUE_ID_PREFIX );
		$admin_url    = Plugin::get_admin_url( self::SLUG );
		$redirect_url = sprintf(
			'%s&message=1&type=export&_views=%d&_cards=%d',
			$admin_url,
			$views_count,
			$cards_count
		);

		$script_code = $this->download_script( $redirect_url );
		$script_node = raw_html( $script_code );
		$tags        = tag( 'script' )
			->content( $script_node );

		$this->html_renderer->print_html( $tags );
		exit;
	}

	protected function register_page(): void {
		if ( false === function_exists( 'acf_options_page' ) ) {
			return;
		}

		$updated_message = $this->get_updated_message();
		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();

		$page_args = array(
			'slug'            => self::SLUG,
			'page_title'      => __( 'Tools', 'acf-views' ),
			'menu_title'      => __( 'Tools', 'acf-views' ),
			'parent_slug'     => sprintf( 'edit.php?post_type=%s', $layout_cpt_name ),
			'position'        => 3,
			'update_button'   => __( 'Apply the Action (single)', 'acf-views' ),
			'updated_message' => $updated_message,
		);

		$options_page = acf_options_page();

		$options_page->add_page( $page_args );
	}

	protected function get_updated_message(): string {
		$type = Query_Arguments::get_string_for_non_action( 'type' );

		$getters = array(
			'export' => fn() => $this->get_export_message(),
			'import' => fn() => $this->get_import_message(),
		);

		if ( key_exists( $type, $getters ) ) {
			return $getters[ $type ]();
		}

		// default message: debug dump generation and 'empty' button press.
		return __( 'Action successfully completed', 'acf-views' );
	}

	protected function get_export_message(): string {
		$views_count = Query_Arguments::get_int_for_non_action( '_views' );
		$cards_count = Query_Arguments::get_int_for_non_action( '_cards' );

		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$views_name            = $layout_labels->item_s_name( $views_count );
		$cards_name            = $post_selection_labels->item_s_name( $cards_count );

		// translators: Success! There were x View(s) and y Card(s) exported.
		$template = __( 'Success! There were %1$d %2$s and %3$d %4$s exported.', 'acf-views' );

		return sprintf(
			$template,
			$views_count,
			$views_name,
			$cards_count,
			$cards_name
		);
	}

	protected function get_import_message(): string {
		$result_message = Query_Arguments::get_string_for_non_action( 'resultMessage' );
		$result_message = esc_html( $result_message );
		$parts          = explode( ';', $result_message );

		$success_view_ids     = self::get_part_ids( $parts, 0 );
		$success_card_ids     = self::get_part_ids( $parts, 1 );
		$fail_view_unique_ids = self::get_part_ids( $parts, 2 );
		$fail_card_unique_ids = self::get_part_ids( $parts, 3 );

		return $this->get_import_result_message(
			$success_view_ids,
			$success_card_ids,
			$fail_view_unique_ids,
			$fail_card_unique_ids
		);
	}

	protected function process_action(): void {
		$this->tools_settings->load( false, '', $this->values );

		$is_export_requested = $this->is_export_requested();

		$actions = array(
			'export'                     => $is_export_requested,
			'backup_current_version'     => $this->tools_settings->is_backup_current_version,
			'download_backup'            => '' !== $this->tools_settings->download_backup_version,
			'import'                     => 0 !== $this->tools_settings->import_file,
			'generate_installation_dump' => $this->tools_settings->is_generate_installation_dump,
			'version_upgrade'            => '' !== $this->tools_settings->upgrade_from_version,
			'flush_caches'               => $this->tools_settings->should_flush_caches,
		);

		$handlers = array(
			'export'                     => fn() => $this->export(),
			'backup_current_version'     => fn() => $this->backup_current_version(),
			'download_backup'            => fn() => $this->download_backup(),
			'import'                     => fn() => $this->import(),
			'generate_installation_dump' => fn() => $this->debug_dump_creator->echo_dump_file(),
			'version_upgrade'            => fn() => $this->upgrade_version(),
			'flush_caches'               => fn() => $this->cache_flusher->flush_caches(),
		);

		$current_action = array_search(
			true,
			$actions,
			true
		);

		if ( is_string( $current_action ) ) {
			$handlers[ $current_action ]();
		}
	}

	protected function is_export_requested(): bool {
		$is_export_all  = $this->tools_settings->is_export_all_views ||
							$this->tools_settings->is_export_all_cards;
		$has_selections = count( $this->tools_settings->export_views ) > 0 ||
							count( $this->tools_settings->export_cards ) > 0;

		return $is_export_all || $has_selections;
	}

	protected function upgrade_version(): void {
		$from_version    = $this->tools_settings->upgrade_from_version;
		$current_version = $this->plugin_meta->get_version();
		$is_allowed      = self::is_version_allowed( $from_version, $current_version );

		if ( $is_allowed ) {
			$this->settings->set_version( $from_version );
			$this->settings->save();

			return;
		}

		$die_message = self::get_invalid_version_message( $from_version );

		wp_die( esc_html( $die_message ) );
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 *
	 * @return string
	 */
	protected function get_import_result_message(
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): string {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$fail_views_count      = count( $fail_view_unique_ids );
		$fail_cards_count      = count( $fail_card_unique_ids );
		$is_success            = 0 === $fail_views_count && 0 === $fail_cards_count;

		if ( $is_success ) {
			$this->is_import_successful = true;

			$summary = $this->get_success_summary( $success_view_ids, $success_card_ids );
		} else {
			$summary = $this->get_failure_summary(
				$success_view_ids,
				$success_card_ids,
				$fail_view_unique_ids,
				$fail_card_unique_ids
			);
		}

		$layout_name         = $layout_labels->plural_name();
		$post_selection_name = $post_selection_labels->plural_name();

		// translators: %s - plural name of the CPT.
		$imported_template = __( 'Imported %s', 'acf-views' );
		// translators: %s - plural name of the CPT.
		$wrong_template = __( 'Wrong %s', 'acf-views' );

		$views_label       = sprintf( $imported_template, $layout_name );
		$cards_label       = sprintf( $imported_template, $post_selection_name );
		$wrong_views_label = sprintf( $wrong_template, $layout_name );
		$wrong_cards_label = sprintf( $wrong_template, $post_selection_name );

		$tags = array(
			$summary,
			tag( 'br' ),
			...self::imported_items_tags( $views_label, $success_view_ids ),
			...self::imported_items_tags( $cards_label, $success_card_ids ),
			...self::failed_items_tags( $wrong_views_label, $fail_view_unique_ids ),
			...self::failed_items_tags( $wrong_cards_label, $fail_card_unique_ids ),
		);

		return $this->html_renderer->render_html( ...$tags );
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 */
	protected function get_success_summary( array $success_view_ids, array $success_card_ids ): string {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$views_count           = count( $success_view_ids );
		$cards_count           = count( $success_card_ids );
		$views_name            = $layout_labels->item_s_name( $views_count );
		$cards_name            = $post_selection_labels->item_s_name( $cards_count );

		// translators: Successfully imported x Layout(s) and y Post Selection(s).
		$template = __( 'Successfully imported %1$d %2$s and %3$d %4$s.', 'acf-views' );

		return sprintf(
			$template,
			$views_count,
			$views_name,
			$cards_count,
			$cards_name
		);
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 */
	protected function get_failure_summary(
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): string {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$success_views_count   = count( $success_view_ids );
		$success_cards_count   = count( $success_card_ids );
		$total_views_count     = $success_views_count + count( $fail_view_unique_ids );
		$total_cards_count     = $success_cards_count + count( $fail_card_unique_ids );
		$views_name            = $layout_labels->item_s_name( $success_views_count );
		$cards_name            = $post_selection_labels->item_s_name( $success_cards_count );

		// translators: Something went wrong. Imported x from y Layout(s) and x from y Post Selections.
		$template = __( 'Something went wrong. Imported %1$d from %2$d %3$s and %4$d from %5$d %6$s.', 'acf-views' );

		return sprintf(
			$template,
			$success_views_count,
			$total_views_count,
			$views_name,
			$success_cards_count,
			$total_cards_count,
			$cards_name
		);
	}

	/**
	 * @param array<int|string,mixed> $json_data
	 *
	 * @throws Exception
	 */
	protected function import_or_update_items( array $json_data ): void {
		$result = $this->importer->import( $json_data );

		$result_message = array(
			implode( ',', $result['success_layout_ids'] ),
			implode( ',', $result['success_selection_ids'] ),
			implode( ',', $result['fail_layout_ids'] ),
			implode( ',', $result['fail_selection_ids'] ),
		);

		$this->import_result_message = implode( ';', $result_message );
	}

	protected function import(): void {
		$path_to_file  = (string) get_attached_file( $this->tools_settings->import_file );
		$wp_filesystem = $this->get_wp_filesystem();
		$is_file_found = strlen( $path_to_file ) > 0 &&
							$wp_filesystem->is_file( $path_to_file );

		if ( $is_file_found ) {
			$this->import_file( $path_to_file );

			return;
		}

		$this->import_result_message = __( 'Import file not found.', 'acf-views' );
	}

	protected function import_file( string $path_to_file ): void {
		$wp_filesystem = $this->get_wp_filesystem();
		$file_content  = (string) $wp_filesystem->get_contents( $path_to_file );
		// remove the prefix, that was added to avoid WP Media library JSON detection.
		$file_content = str_replace( 'Advanced Views:', '', $file_content );

		$json_data = self::decode_import_data( $file_content );

		if ( is_array( $json_data ) ) {
			$this->import_or_update_items( $json_data );

			wp_delete_attachment( $this->tools_settings->import_file, true );

			$this->redirect_to_import_result();
		}

		$this->import_result_message = __( 'Import file is not a valid JSON.', 'acf-views' );
	}

	protected function redirect_to_import_result(): void {
		$admin_url = Plugin::get_admin_url( self::SLUG );
		$url       = sprintf(
			'%s&message=1&type=import&isSuccess=%s&resultMessage=%s',
			$admin_url,
			$this->is_import_successful,
			$this->import_result_message
		);

		wp_safe_redirect( $url );
		exit;
	}

	protected function download_script( string $redirect_url ): string {
		ob_start();
		?>
			(function () {
				function save() {
					const data = <?php echo wp_json_encode( $this->export_data ); ?>;

					let date = new Date().toISOString().slice(0, 10);
					let timestamp = new Date().getTime();
					// .txt to pass WP Media library
					let fileName = `advanced-views-export-${date}-${timestamp}.txt`;
					// add some text prefix to avoid WP Media library to think it's a JSON
					let content = "Advanced Views:" + JSON.stringify(data);

					const file = new File([content], fileName, {
						type: 'application/json',
					})

					let toolsUrl = "<?php echo esc_url_raw( $redirect_url ); ?>";

					const a = document.createElement('a');

					a.href = URL.createObjectURL(file);
					a.download = fileName;
					a.click();

					window.location.href = toolsUrl;
				}

				'loading' === document.readyState ?
					window.document.addEventListener('DOMContentLoaded', save) :
					save();
			}())
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @param string[] $post_ids
	 *
	 * @return Html_Node[]
	 */
	protected static function imported_items_tags( string $label, array $post_ids ): array {
		$has_ids = count( $post_ids ) > 0;

		if ( $has_ids ) {
			$edit_links = array_map(
				static fn( $post_id ) => self::create_edit_link( (int) $post_id ),
				$post_ids
			);
			$links      = self::join_with_breaks( $edit_links );

			return array(
				tag( 'br' ),
				$label . ':',
				tag( 'br' ),
				tag( 'br' ),
				' ',
				...$links,
				'.',
				tag( 'br' ),
			);
		}

		return array();
	}

	/**
	 * @param string[] $unique_ids
	 *
	 * @return Html_Node[]
	 */
	protected static function failed_items_tags( string $label, array $unique_ids ): array {
		$has_ids = count( $unique_ids ) > 0;

		if ( $has_ids ) {
			$ids = self::join_with_breaks( $unique_ids );

			return array(
				$label . ': ',
				...$ids,
				'.',
				tag( 'br' ),
			);
		}

		return array();
	}

	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	protected static function join_with_breaks( array $nodes ): array {
		$result = array();

		foreach ( $nodes as $index => $node ) {
			if ( $index > 0 ) {
				$result[] = tag( 'br' );
			}

			$result[] = $node;
		}

		return $result;
	}

	protected static function get_invalid_version_message( string $from_version ): string {
		$invalid_version_message = __( 'Invalid version number', 'acf-views' );

		return sprintf( '%s (%s)', $invalid_version_message, $from_version );
	}

	/**
	 * @param array<int|string> $ids
	 */
	protected static function count_ids_by_prefix( array $ids, string $prefix ): int {
		$has_prefix = static function ( $id ) use ( $prefix ): bool {
			$position = strpos( (string) $id, $prefix );

			return is_int( $position );
		};

		$matched_ids = array_filter( $ids, $has_prefix );

		return count( $matched_ids );
	}

	/**
	 * @param string[] $parts
	 *
	 * @return string[]
	 */
	protected static function get_part_ids( array $parts, int $index ): array {
		$list      = string( $parts, $index );
		$is_filled = strlen( $list ) > 0;

		return $is_filled ?
			explode( ',', $list ) :
			array();
	}

	protected static function is_version_allowed( string $from_version, string $current_version ): bool {
		$is_valid = Version_Migrator::is_valid_version( $from_version );

		if ( $is_valid ) {
			// allow entering only previous plugin versions.
			$is_newer = Version_Migrator::is_version_lower( $current_version, $from_version );

			return ! $is_newer;
		}

		return false;
	}

	/**
	 * @param string[] $slugs
	 *
	 * @return string[]|null
	 */
	protected static function get_export_slugs( bool $is_export_all, array $slugs ): ?array {
		$is_all = $is_export_all && 0 === count( $slugs );

		return $is_all ?
			null :
			$slugs;
	}

	protected static function create_edit_link( int $post_id ): Html_Tag {
		$raw_link   = get_edit_post_link( $post_id );
		$edit_link  = string( $raw_link );
		$post_title = get_the_title( $post_id );

		$attributes = array(
			'href'   => $edit_link,
			'target' => '_blank',
		);

		return tag( 'a' )
			->attributes( $attributes )
			->content( $post_title );
	}

	/**
	 * @return array<int|string,mixed>|null null when the content isn't a valid JSON
	 */
	protected static function decode_import_data( string $file_content ): ?array {
		$json_data  = json_decode( $file_content, true );
		$error_code = json_last_error();

		if ( JSON_ERROR_NONE === $error_code ) {
			return arr( $json_data );
		}

		return null;
	}
}
