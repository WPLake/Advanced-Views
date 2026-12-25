<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * Shown while the migration lock is held: by a running migration, or a failed one waiting for a retry.
 */
final class Migration_Notice extends Actor_Base implements Actor {
	private Migration_Locker $locker;
	private Html_Renderer $html_renderer;

	public function __construct( Migration_Locker $locker, Html_Renderer $html_renderer ) {
		$this->locker        = $locker;
		$this->html_renderer = $html_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'admin_notices', array( $this, 'maybe_print_notice' ) );
	}

	// checked at the printing time, after the own migration of this request is complete.
	public function maybe_print_notice(): void {
		if ( Avf_User::can_manage() &&
			$this->locker->is_locked() ) {
			$this->print_notice();
		}
	}

	protected function print_notice(): void {
		$running_text = sprintf(
			// translators: %s is the plugin name.
			__( '%s is migrating. This message should disappear within a few minutes.', 'acf-views' ),
			Plugin::get_name()
		);
		$tools_url = Plugin::get_admin_url( Plugin::TOOLS_PAGE_SLUG );

		$logs_link =
			tag( 'a' )
			->attributes( array( 'href' => $tools_url ) )
			->content( __( 'check the plugin logs', 'acf-views' ) );
		$paragraph =
			tag( 'p' )
			->content(
				$running_text,
				tag( 'br' ),
				__( 'If it keeps appearing after page reloads,', 'acf-views' ),
				' ',
				$logs_link,
				'.'
			);
		$notice    =
			tag( 'div' )
			->attributes( array( 'class' => 'notice notice-info' ) )
			->content( $paragraph );

		$this->html_renderer->print_html( $notice );
	}
}
