<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Assets\Runtime\Style\Tailwind;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Theme_Store;

defined( 'ABSPATH' ) || exit;

final class Tailwind_Globals {
	private Theme_Store $theme_store;

	public function __construct( Theme_Store $theme_store ) {
		$this->theme_store = $theme_store;
	}

	public function get_global_styles(): string {
		$globals_file = $this->find_globals_file();
		$is_found     = strlen( $globals_file ) > 0;

		if ( $is_found ) {
			$wp_filesystem = $this->theme_store->get_wp_filesystem();

			return (string) $wp_filesystem->get_contents( $globals_file );
		}

		return '';
	}

	protected function find_globals_file(): string {
		if ( $this->theme_store->is_active() ) {
			$base_folder           = $this->theme_store->get_target_base_folder();
			$tailwind_globals_file = sprintf( '%s/tailwind.css', $base_folder );

			return $this->filter_existing_file( $tailwind_globals_file );
		}

		return '';
	}

	protected function filter_existing_file( string $file ): string {
		$wp_filesystem = $this->theme_store->get_wp_filesystem();

		return $wp_filesystem->exists( $file ) ?
			$file :
			'';
	}
}
