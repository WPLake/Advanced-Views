<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Integration\Gutenberg;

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

final class Layout_Gutenberg_Block extends Actor_Base implements Actor {
	// prefixed by the plugin name for wp.org Plugin directory discover.
	const NAME = Plugin::PRODUCT_SLUG . '/layout';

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
		$layout_attributes = self::get_attribute_declarations();
		$common_attributes = Cpt_Gutenberg_Block::get_attribute_declarations();

		$attributes = array_merge(
			$layout_attributes,
			$common_attributes
		);

		register_block_type(
			__DIR__ . '/block.json',
			array(
				'category'        => Cpt_Integration_Category::NAME,
				'supports'        => Cpt_Gutenberg_Block::get_supports(),
				'attributes'      => $attributes,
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
			$this->asset_resolver->get_asset_url( 'js/admin/post-type/layouts/gutenberg/layout-gutenberg.min.js' ),
			Cpt_Gutenberg_Block::get_block_js_dependencies(),
			$this->asset_resolver->get_version(),
			true
		);

		wp_localize_script(
			self::NAME,
			'avfLayoutBlock',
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
		$attrs = array_merge(
			array(
				'id'        => string( $attributes, 'layoutId' ),
				'object-id' => string( $attributes, 'objectId' ),
			),
			self::parse_lookup_attributes( $attributes ),
			Cpt_Gutenberg_Block::parse_attributes( $attributes ),
		);

		return array_filter(
			$attrs,
			fn( string $value ): bool => strlen( $value ) > 0
		);
	}

	/**
	 * @param array<string,mixed> $attributes
	 *
	 * @return array<string,string>
	 */
	protected static function parse_lookup_attributes( array $attributes ): array {
		return array(
			'post-slug'  => string( $attributes, 'postSlug' ),
			'user-id'    => string( $attributes, 'userId' ),
			'term-id'    => string( $attributes, 'termId' ),
			'menu-slug'  => string( $attributes, 'menuSlug' ),
			'comment-id' => string( $attributes, 'commentId' ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected static function get_attribute_declarations(): array {
		return array(
			'layoutId'     => array(
				'type'    => 'string',
				'default' => '',
			),
			'objectId'     => array(
				'type'    => 'string',
				'default' => '',
			),
			'objectSource' => array(
				'type'    => 'string',
				'default' => 'post',
			),
			'postLookup'   => array(
				'type'    => 'string',
				'default' => 'current',
			),
			'postId'       => array(
				'type'    => 'string',
				'default' => '',
			),
			'userId'       => array(
				'type'    => 'string',
				'default' => '',
			),
			'termId'       => array(
				'type'    => 'string',
				'default' => '',
			),
			'menuSlug'     => array(
				'type'    => 'string',
				'default' => '',
			),
			'postSlug'     => array(
				'type'    => 'string',
				'default' => '',
			),
			'commentId'    => array(
				'type'    => 'string',
				'default' => '',
			),
		);
	}
}
