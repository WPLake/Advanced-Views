<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Layout_Context_Provider {
	private Engines_Storage $engines_storage;

	public function __construct( Engines_Storage $engines_storage ) {
		$this->engines_storage = $engines_storage;
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_ui_template_context( Layout_Settings $layout_settings ): array {
		$description  = __( 'Context of a WordPress template, to use when editing it', 'acf-views' );
		$file_context = $this->get_file_template_context( $layout_settings );

		return array_merge(
			array(
				'description' => $description,
			),
			$file_context
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function get_file_template_context( Layout_Settings $layout_settings ): array {
		return array(
			'type'            => $layout_settings->get_type_label(),
			'template_engine' => $this->compose_engine_label( $layout_settings->template_engine ),
		);
	}

	protected function compose_engine_label( string $template_engine ): string {
		$choices = $this->engines_storage->get_choices();
		$label   = string(
			$choices,
			$template_engine,
			$template_engine
		);
		$version = $this->engines_storage->resolve_version( $template_engine );

		return is_string( $version ) ?
			sprintf( '%s v%s', $label, $version ) :
			$label;
	}
}
