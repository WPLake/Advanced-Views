<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard\Html;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Environment\External_Links;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Postbox_Printer {
	protected Html_Renderer $html_renderer;
	public function __construct( Html_Renderer $html_renderer ) {
		$this->html_renderer = $html_renderer;
	}

	/**
	 * @param array<string,string> $arguments
	 */
	public function print_postbox_shortcode(
		string $unique_id,
		bool $is_short,
		Public_Cpt $public_cpt,
		string $entry_name,
		bool $is_single,
		bool $is_internal_usage_only = false,
		array $arguments = array()
	): void {
		$nodes = $this->postbox_shortcode_nodes(
			$unique_id,
			$is_short,
			$public_cpt,
			$entry_name,
			$is_single,
			$is_internal_usage_only,
			$arguments
		);

		$this->html_renderer->print_html( ...$nodes );
	}

	/**
	 * @param array<string,string> $arguments Extra shortcode arguments, name => value.
	 *
	 * @return Html_Node[]
	 */
	public function postbox_shortcode_nodes(
		string $unique_id,
		bool $is_short,
		Public_Cpt $public_cpt,
		string $entry_name,
		bool $is_single,
		bool $is_internal_usage_only = false,
		array $arguments = array()
	): array {
		if ( $is_internal_usage_only ) {
			return array( __( '(internal use only)', 'acf-views' ) );
		}

		$shortcode_name = $public_cpt->shortcode();
		$arguments      = array_merge( array( 'id' => $unique_id ), $arguments );
		$arguments_text = self::shortcode_arguments( $arguments );
		$shortcode      = sprintf(
			'[%s name="%s"%s]',
			$shortcode_name,
			$entry_name,
			$arguments_text
		);

		return array( self::shortcode_tags( $shortcode, $is_short, $is_single ) );
	}

	/**
	 * @return Html_Node[]
	 */
	public function postbox_argument_nodes( string $argument ): array {
		return array( self::shortcode_tags( $argument, true, true ) );
	}

	public function print_postbox_upgrade(): void {
		$description = __(
			'Enable advanced features like repeater fields, AJAX pagination, sliders, and lightboxes.',
			'acf-views'
		);

		$button_label = __( 'Upgrade to Pro', 'acf-views' );
		$tags         = self::support_postbox_tags(
			array( $description ),
			External_Links::PRO_VERSION_URL,
			$button_label
		);

		$this->html_renderer->print_html( $tags );
	}

	public function print_postbox_support(): void {
		$description = __( "We're here to help you with your questions.", 'acf-views' );
		$free_note   = __( 'Free support is handled through the WordPress.org forum.', 'acf-views' );

		$button_label = __( 'Get support', 'acf-views' );
		$tags         = self::support_postbox_tags(
			array( $description, tag( 'br' ), $free_note ),
			'https://wordpress.org/support/plugin/acf-views/',
			$button_label
		);

		$this->html_renderer->print_html( $tags );
	}

	/**
	 * @param array<string,string> $arguments
	 */
	protected static function shortcode_arguments( array $arguments ): string {
		$names = array_keys( $arguments );
		$pairs = array_map(
			fn( string $name, string $value ): string => sprintf( ' %s="%s"', $name, $value ),
			$names,
			$arguments
		);

		return implode( '', $pairs );
	}

	protected static function shortcode_tags( string $shortcode, bool $is_short, bool $is_single ): Html_Tag {
		$type            = $is_short ?
			'short' :
			'full';
		$container_class = sprintf( 'av-shortcodes av-shortcodes--type--%s', $type );
		$code            = tag( 'span' )
			->attributes(
				array(
					'class' => 'av-shortcodes__code av-shortcodes__code--type--short',
					'title' => __( 'Click to copy', 'acf-views' ),
				)
			)
			->content(
				$shortcode
			);
		$details         = $is_short ?
			array() :
			array(
				tag( 'hr' )
					->attributes( array( 'class' => 'av-shortcodes__delimiter' ) ),
				...self::shortcode_details_tags( $is_single ),
			);

		return tag( 'av-shortcodes' )
			->attributes(
				array(
					'class'             => $container_class,
					'data-copied-label' => __( 'Copied!', 'acf-views' ),
				)
			)
			->content(
				$code,
				...$details
			);
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function shortcode_details_tags( bool $is_single ): array {
		$gutenberg_answer = $is_single ?
			__( 'Paste it into the AV Post Selection block.', 'acf-views' ) :
			__( 'Paste it into the AV Layout block.', 'acf-views' );
		$elementor_answer = $is_single ?
			__( 'Paste it into the AV Post Selection widget.', 'acf-views' ) :
			__( 'Paste it into the AV Layout widget.', 'acf-views' );

		$gutenberg_question = __( 'Using Gutenberg?', 'acf-views' );
		$elementor_question = __( 'Using Elementor?', 'acf-views' );

		return array(
			self::embed_hint_tags( $gutenberg_question, $gutenberg_answer ),
			self::embed_hint_tags( $elementor_question, $elementor_answer ),
		);
	}

	protected static function embed_hint_tags( string $question, string $answer ): Html_Tag {
		return tag( 'p' )
			->attributes( array( 'class' => 'av-shortcodes__hint' ) )
			->content(
				$question,
				tag( 'br' ),
				$answer
			);
	}

	/**
	 * @param Html_Node[] $description
	 */
	protected static function support_postbox_tags( array $description, string $url, string $button_label ): Html_Tag {
		$button    = self::button_link_tags( $url, $button_label );
		$paragraph = tag( 'p' )
			->content(
				...$description
			);

		return tag( 'div' )
			->content(
				$paragraph,
				$button
			);
	}

	protected static function button_link_tags( string $url, string $label ): Html_Tag {
		return tag( 'a' )
			->attributes(
				array(
					'class'  => 'button button-primary button-large',
					'href'   => $url,
					'target' => '_blank',
				)
			)
			->content(
				$label
			);
	}
}
