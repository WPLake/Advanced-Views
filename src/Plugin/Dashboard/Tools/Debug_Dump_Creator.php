<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard\Tools;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Tools_Settings;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\Environment_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Error_Recorder;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use WP_Query;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Debug_Dump_Creator {
	private Tools_Settings $tools_settings;
	private Logger $logger;
	private Error_Recorder $error_recorder;
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Tools_Settings $tools_settings,
		Logger $logger,
		Error_Recorder $error_recorder,
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage,
		Html_Renderer $html_renderer
	) {
		$this->tools_settings                   = $tools_settings;
		$this->logger                           = $logger;
		$this->error_recorder                   = $error_recorder;
		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
		$this->html_renderer                    = $html_renderer;
	}

	public function echo_dump_file(): void {
		$dump_data    = $this->get_dump_data();
		$redirect_url = add_query_arg( array( 'message' => 1 ) );

		$script_code = self::download_script( $dump_data, $redirect_url );
		$script_node = raw_html( $script_code );
		$tags        = tag( 'script' )
			->content( $script_node );

		$this->html_renderer->print_html( $tags );
		exit;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_dump_data(): array {
		return array(
			'error_logs'  => $this->error_recorder->get_error_logs(),
			'logs'        => $this->logger->get_logs(),
			'cpt_data'    => $this->get_cpt_dump_data(),
			'environment' => array(
				'theme'        => Environment_Detector::get_theme_data(),
				'installation' => Environment_Detector::get_installation_data(),
			),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_cpt_dump_data(): array {
		$layout_data    = $this->get_layout_dump_data();
		$selection_data = $this->get_selection_dump_data();

		return array_merge( $layout_data, $selection_data );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_layout_dump_data(): array {
		$cpt_name = Hard_Layout_Cpt::cpt_name();
		$posts    = self::get_slug_posts( $cpt_name, $this->tools_settings->dump_views );

		$export_data = array();

		foreach ( $posts as $post ) {
			$layout_data = $this->layouts_settings_storage->get( $post->post_name );
			// we don't need to save defaults.
			$export_data[ $post->post_name ] = $layout_data->getFieldValues( '', true );
		}

		return $export_data;
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_selection_dump_data(): array {
		$cpt_name = Hard_Post_Selection_Cpt::cpt_name();
		$posts    = self::get_slug_posts( $cpt_name, $this->tools_settings->dump_cards );

		$export_data = array();

		foreach ( $posts as $post ) {
			$selection_data = $this->post_selections_settings_storage->get( $post->post_name );
			$unique_id      = $selection_data->get_unique_id();
			// we don't need to save defaults.
			$export_data[ $unique_id ] = $selection_data->getFieldValues( '', true );
		}

		return $export_data;
	}

	/**
	 * @param string[] $slugs
	 *
	 * @return WP_Post[] none for an empty slug list
	 */
	protected static function get_slug_posts( string $post_type, array $slugs ): array {
		$has_slugs = count( $slugs ) > 0;

		return $has_slugs ?
			self::get_posts( $post_type, $slugs ) :
			array();
	}

	/**
	 * @param string[] $slugs
	 *
	 * @return WP_Post[]
	 */
	protected static function get_posts( string $post_type, array $slugs ): array {
		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => - 1,
			'post_name__in'  => $slugs,
		);

		$wp_query = new WP_Query( $query_args );

		/**
		 * @var WP_Post[]
		 */
		return $wp_query->get_posts();
	}

	/**
	 * @param array<string,mixed> $dump_data
	 */
	protected static function download_script( array $dump_data, string $redirect_url ): string {
		ob_start();
		?>
			(function () {
				function save() {
					const data = <?php echo wp_json_encode( $dump_data ); ?>;

					let date = new Date().toISOString().slice(0, 10);
					let timestamp = new Date().getTime();
					let fileName = `advanced-views-debug-dump-${date}-${timestamp}.json`;
					let content = JSON.stringify(data);

					const file = new File([content], fileName, {
						type: 'application/json',
					})

					let settingsUrl = "<?php echo esc_url_raw( $redirect_url ); ?>";

					const a = document.createElement('a');

					a.href = URL.createObjectURL(file);
					a.download = fileName;
					a.click();
					window.location.href = settingsUrl;
				}

				'loading' === document.readyState ?
					window.document.addEventListener('DOMContentLoaded', save) :
					save();
			}())
		<?php
		return (string) ob_get_clean();
	}
}
