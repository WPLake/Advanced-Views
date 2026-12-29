<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Overview;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 * @phpstan-import-type Relation_Link from Relation_Resolver
 */
final class Relation_Html_Printer {
	const BOX_BR_COUNT    = 2;
	const COLUMN_BR_COUNT = 2;

	private Relation_Resolver $relation_resolver;
	private Layout_Cpt $layouts_cpt;

	public function __construct( Relation_Resolver $relation_resolver, Layout_Cpt $layouts_cpt ) {
		$this->relation_resolver = $relation_resolver;
		$this->layouts_cpt       = $layouts_cpt;
	}

	/**
	 * Label, line breaks, links; the sections are separated by line breaks.
	 *
	 * @return Html_Node[]
	 */
	public function compose_relations_box( Layout_Settings $layout_settings ): array {
		$nodes = array();

		foreach ( $this->resolve_relations( $layout_settings ) as $label => $links ) {
			$separator = count( $nodes ) > 0 ?
				self::compose_breaks( self::BOX_BR_COUNT ) :
				array();
			$heading   = array_merge(
				array( tag( 'strong' )->content( $label ) ),
				self::compose_breaks( self::BOX_BR_COUNT )
			);
			$nodes     = array_merge( $nodes, $separator, $heading, self::compose_links( $links ) );
		}

		return count( $nodes ) > 0 ?
			$nodes :
			array( __( 'No relations yet.', 'acf-views' ) );
	}

	/**
	 * Every section is a paragraph label followed by links; the sections are separated by line breaks.
	 *
	 * @return Html_Node[]
	 */
	public function compose_relations_column( Layout_Settings $layout_settings ): array {
		$nodes = array();

		foreach ( $this->resolve_relations( $layout_settings ) as $label => $links ) {
			$separator = count( $nodes ) > 0 ?
				self::compose_breaks( self::COLUMN_BR_COUNT ) :
				array();
			$nodes     = array_merge( $nodes, $separator, array( tag( 'p' )->content( $label ) ), self::compose_links( $links ) );
		}

		return $nodes;
	}

	/**
	 * @return array<string, Relation_Link[]> label => links, only the filled sections
	 */
	protected function resolve_relations( Layout_Settings $layout_settings ): array {
		$relations = array(
			__( 'Field Groups:', 'acf-views' ) => $this->relation_resolver->resolve_group_links( $layout_settings ),
			$this->compose_layouts_label()     => $this->relation_resolver->resolve_layout_links( $layout_settings ),
		);

		return array_filter( $relations );
	}

	protected function compose_layouts_label(): string {
		$plural_name = $this->layouts_cpt
			->labels()
			->plural_name();
		// translators: %s: CPT plural name.
		$label_template = __( 'Nested %s:', 'acf-views' );

		return sprintf( $label_template, $plural_name );
	}

	/**
	 * @param Relation_Link[] $links
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_links( array $links ): array {
		$nodes      = array();
		$last_index = count( $links ) - 1;

		foreach ( $links as $index => $link ) {
			$is_last    = $index === $last_index;
			$link_nodes = self::compose_link_nodes( self::compose_link( $link ), $is_last );
			$nodes      = array_merge( $nodes, $link_nodes );
		}

		return $nodes;
	}

	/**
	 * @param Relation_Link $link
	 */
	protected static function compose_link( array $link ): Html_Tag {
		$attributes = array(
			'href'        => $link['url'],
			'target'      => '_blank',
			'style'       => array( 'transition' => 'all .3s ease' ),
			'onMouseOver' => "this.style.filter='brightness(30%)'",
			'onMouseOut'  => "this.style.filter='brightness(100%)'",
		);

		return tag( 'a' )
			->attributes( $attributes )
			->content( $link['title'] );
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function compose_link_nodes( Html_Tag $link, bool $is_last ): array {
		return $is_last ?
			array( $link ) :
			array( $link, ', ' );
	}

	/**
	 * @return Html_Tag[]
	 */
	protected static function compose_breaks( int $br_count ): array {
		$breaks = array();

		for ( $counter = 0; $counter < $br_count; ++$counter ) {
			$breaks[] = tag( 'br' );
		}

		return $breaks;
	}
}
