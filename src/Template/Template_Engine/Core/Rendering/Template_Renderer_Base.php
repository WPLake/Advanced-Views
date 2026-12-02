<?php
declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Rendering;

defined( 'ABSPATH' ) || exit;

use Closure;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Throwable;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

abstract class Template_Renderer_Base extends Loggable_Actor implements Template_Renderer {
	protected Settings_Storage $settings;
	protected Html_Renderer $html_renderer;

	public function __construct( Logger $logger, Settings_Storage $settings, Html_Renderer $html_renderer ) {
		parent::__construct( $logger );

		$this->settings      = $settings;
		$this->html_renderer = $html_renderer;
	}

	public static function extract_error_message( string $markup ): string {
		preg_match( '/<span class="acf-views__error-message">(.*)$/', $markup, $error_message );

		$error_message = $error_message[1] ?? '';
		$error_message = str_replace( '</span>', '', $error_message );
		$error_message = trim( $error_message );

		return $error_message;
	}

	protected function print_error_message( string $unique_view_id, string $error_message ): void {
		$message = tag( 'span' )
			->attributes( array( 'class' => 'acf-views__error-message' ) )
			->content(
				$error_message
			);

		$tags = tag( 'p' )
			->attributes(
				array(
					'style' => 'color:red;',
					'class' => 'acf-views__error',
				)
			)
			->content(
				sprintf( 'Advanced Views (%s) template: ', $unique_view_id ),
				$message
			);

		$this->html_renderer->print_html( $tags );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function handle_error(
		Throwable $error,
		string $template,
		array $args,
		string $unique_id,
		bool $is_validation
	): void {
		$is_debug_mode = Avf_User::can_manage() &&
						$this->settings->is_dev_mode();

		$error_message = $error->getMessage();

		// the right line number is available only for unminified template (for validation during saving).
		if ( $is_validation ) {
			$error_message .= ' Line ' . $error->getLine();
		} else {
			// only real render error should be logged
			// (we don't need to log the validation attempts).
			$this->logger->warning(
				"can't render the template, as it contains an error",
				array(
					'unique_id' => $unique_id,
					'error'     => $error_message,
				)
			);
		}

		$this->print_error_message( $unique_id, $error_message );

		// do not include in case of the validation, it doesn't have sense + breaks the error grep regex.
		if ( $is_debug_mode &&
			! $is_validation ) {
			$tags = tag( 'pre' )
				->content(
					// @phpcs:ignore WordPress.PHP.DevelopmentFunctions
					print_r(
						array(
							'template' => $template,
							'args'     => $this->replace_closures( $args ),
						),
						true
					)
				);

			$this->html_renderer->print_html( $tags );
		}
	}

	/**
	 * A closure dump drags in its bound objects (container, engine...) and exhausts the memory.
	 *
	 * @param array<int|string,mixed> $items
	 *
	 * @return array<int|string,mixed>
	 */
	protected function replace_closures( array $items ): array {
		foreach ( $items as $key => $item ) {
			if ( $item instanceof Closure ) {
				$items[ $key ] = '[closure]';
			} elseif ( is_array( $item ) ) {
				$items[ $key ] = $this->replace_closures( $item );
			}
		}

		return $items;
	}
}
