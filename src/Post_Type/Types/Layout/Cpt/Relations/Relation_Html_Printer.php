<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Relations;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 * @phpstan-import-type Relation_Link from Relation_Resolver
 */
final class Relation_Html_Printer {
	private Relation_Resolver $relation_resolver;
	private Layout_Cpt $layouts_cpt;

	public function __construct( Relation_Resolver $relation_resolver, Layout_Cpt $layouts_cpt ) {
		$this->relation_resolver = $relation_resolver;
		$this->layouts_cpt       = $layouts_cpt;
	}

	/**
	 * @param int $br_count how many line breaks follow a label and separate the sections
	 *
	 * @return Html_Node[]
	 */
	public function compose_relation_nodes( Layout_Settings $layout_settings, int $br_count ): array {
		$groups_label  = __( 'Field Groups:', 'acf-views' );
		$layouts_label = $this->compose_layouts_label();

		$group_links  = $this->relation_resolver->resolve_group_links( $layout_settings );
		$layout_links = $this->relation_resolver->resolve_layout_links( $layout_settings );

		$group_section  = self::compose_section( $groups_label, $group_links, $br_count );
		$layout_section = self::compose_section( $layouts_label, $layout_links, $br_count );

		$sections = array( $group_section, $layout_section );
		$nodes    = self::join_sections( $sections, $br_count );

		$is_filled = count( $nodes ) > 0;

		if ( $is_filled ) {
			return $nodes;
		}

		return array( __( 'No relations.', 'acf-views' ) );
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
	protected static function compose_section( string $label, array $links, int $br_count ): array {
		$is_filled = count( $links ) > 0;

		if ( $is_filled ) {
			$bold_label = tag( 'strong' )->content( $label );
			$breaks     = self::compose_breaks( $br_count );
			$link_nodes = self::compose_links( $links );

			return array_merge( array( $bold_label ), $breaks, $link_nodes );
		}

		return array();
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
	 * @param Html_Node[] $section
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_closed_section( array $section, int $br_count ): array {
		$is_filled = count( $section ) > 0;

		if ( $is_filled ) {
			$breaks = self::compose_breaks( $br_count );

			return array_merge( $section, $breaks );
		}

		return array();
	}

	/**
	 * @param array<int, Html_Node[]> $sections
	 *
	 * @return Html_Node[]
	 */
	protected static function join_sections( array $sections, int $br_count ): array {
		$nodes = array();

		foreach ( $sections as $section ) {
			$closed_section = self::compose_closed_section( $section, $br_count );
			$nodes          = array_merge( $nodes, $closed_section );
		}

		// drops the separator that trails the last section.
		array_splice( $nodes, - $br_count );

		return $nodes;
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
