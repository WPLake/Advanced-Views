<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Integration\Gutenberg;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Core\Cpt_Integration_Category;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Core\Cpt_Item_Picker;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Editor\Gutenberg\Cpt_Gutenberg_Block;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Selection_Gutenberg_Block extends Actor_Base implements Actor {
	// prefixed by the plugin name for wp.org Plugin directory discover.
	const NAME = Plugin::PRODUCT_SLUG . '/post-selection';

	private Asset_Resolver $asset_resolver;
	private Cpt_Item_Picker $item_picker;
	private Cpt_Gutenberg_Block $cpt_block;
	private Route_Detector $route_detector;

	public function __construct(
		Asset_Resolver $asset_resolver,
		Cpt_Item_Picker $item_picker,
		Cpt_Gutenberg_Block $cpt_block
	) {
		$this->asset_resolver = $asset_resolver;
		$this->item_picker    = $item_picker;
		$this->cpt_block      = $cpt_block;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		$this->route_detector = $route_detector;

		self::add_action( 'init', array( $this, 'register_block' ) );

		if ( $route_detector->is_admin_route() ) {
			self::add_filter( 'block_categories_all', array( Cpt_Gutenberg_Block::class, 'add_block_category' ) );
			self::add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
		}
	}

	public function register_block(): void {
		register_block_type(
			__DIR__ . '/block.json',
			array(
				'category'        => Cpt_Integration_Category::NAME,
				'supports'        => array_merge(
					Cpt_Gutenberg_Block::get_supports(),
					array( 'inserter' => false )
				),
				'attributes'      => array_merge(
					array(
						'selectionId' => array(
							'type'    => 'string',
							'default' => '',
						),
					),
					Cpt_Gutenberg_Block::get_attribute_declarations()
				),
				'render_callback' => array( $this, 'render_block' ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attributes
	 */
	public function render_block( array $attributes ): string {
		$attrs = self::parse_attributes( $attributes );

		return $this->cpt_block->render_block( $attrs, $this->route_detector->is_admin_route() );
	}

	public function enqueue_editor_assets(): void {
		wp_enqueue_script(
			self::NAME,
			$this->asset_resolver->get_asset_url( 'js/admin/post-type/post-selections/gutenberg/selection-gutenberg.min.js' ),
			Cpt_Gutenberg_Block::get_block_js_dependencies(),
			$this->asset_resolver->get_version(),
			true
		);

		wp_localize_script(
			self::NAME,
			'avfSelectionBlock',
			array(
				'blockName'  => self::NAME,
				'itemPicker' => $this->item_picker->get_public_js_data(),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attributes
	 *
	 * @return array<string,string>
	 */
	protected static function parse_attributes( array $attributes ): array {
		$selection_id = string( $attributes, 'selectionId' );
		$common_attrs = Cpt_Gutenberg_Block::parse_attributes( $attributes );

		$attrs = array_merge(
			array( 'id' => $selection_id ),
			$common_attrs
		);

		return array_filter(
			$attrs,
			fn( string $value ): bool => strlen( $value ) > 0
		);
	}
}
