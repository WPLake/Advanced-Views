<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provision;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * Checks that the theme storage folder is writable, and warns in the admin when it isn't.
 */
final class Writable_Dir_Checker extends Actor_Base {
	private Html_Renderer $html_renderer;

	public function __construct( Html_Renderer $html_renderer ) {
		$this->html_renderer = $html_renderer;
	}

	public function check_write_access( string $folder, Route_Detector $route_detector ): void {
		$is_check_failed = self::is_write_check_failed( $folder, $route_detector );

		if ( $is_check_failed ) {
			$this->show_warning( $folder );
		}
	}

	protected function print_notice( string $folder ): void {
		$notice = self::compose_notice( $folder );

		$this->html_renderer->print_html( $notice );
	}

	protected function show_warning( string $folder ): void {
		self::add_action(
			'admin_notices',
			fn() => $this->print_notice( $folder )
		);
	}

	protected static function is_write_check_failed( string $folder, Route_Detector $route_detector ): bool {
		$is_list_route = self::is_list_route( $route_detector );

		if ( $is_list_route ) {
			$is_writable = self::is_folder_writable( $folder );

			return ! $is_writable;
		}

		return false;
	}

	protected static function compose_notice( string $folder ): Html_Tag {
		$not_writable_label = __( 'The theme storage directory is not writable.', 'acf-views' );
		$not_writable_text  = sprintf(
			'%s (path = %s)',
			$not_writable_label,
			$folder
		);

		$permissions_label = __( 'Check and fix file permissions to work with Views and Cards.', 'acf-views' );
		$warning_label     = __(
			'Note: Do not disable the Theme storage feature before fixing it, otherwise your data will be lost.',
			'acf-views'
		);

		$line_break = tag( 'br' );
		$paragraph  = tag( 'p' )
			->content(
				$not_writable_text,
				$line_break,
				$permissions_label,
				$line_break,
				$warning_label
			);

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-error' ) )
			->content( $paragraph );
	}

	protected static function is_folder_writable( string $folder ): bool {
		$test_file     = sprintf( '%s/test.txt', $folder );
		$wp_filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		// the best way to check is to make test write
		// (check of permissions or 'is_writable' is not enough, as it can be set to 777, but the folder can be owned by another user).
		$is_written = $wp_filesystem->put_contents( $test_file, 'test' );

		if ( $is_written ) {
			$content = $wp_filesystem->get_contents( $test_file );

			$is_writable = 'test' === $content;

			$is_removed = $wp_filesystem->delete( $test_file );

			$is_confirmed = $is_writable &&
				$is_removed;

			return $is_confirmed;
		}

		return false;
	}

	/**
	 * Checked only for the list screens (for better performance).
	 */
	protected static function is_list_route( Route_Detector $route_detector ): bool {
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();

		$is_layout_list    = $route_detector->is_cpt_admin_route( $layout_cpt_name, Route_Detector::CPT_LIST );
		$is_selection_list = $route_detector->is_cpt_admin_route( $selection_cpt_name, Route_Detector::CPT_LIST );

		$is_list = $is_layout_list || $is_selection_list;

		return $is_list;
	}
}
