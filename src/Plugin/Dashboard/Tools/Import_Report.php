<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Dashboard\Tools;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Builds the result message of an import from the request arguments.
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Import_Report {
	private Layout_Cpt $layouts_cpt;
	private Selection_Cpt $post_selections_cpt;
	private Html_Renderer $html_renderer;
	private bool $is_successful;

	public function __construct(
		Layout_Cpt $layouts_cpt,
		Selection_Cpt $post_selections_cpt,
		Html_Renderer $html_renderer
	) {
		$this->layouts_cpt         = $layouts_cpt;
		$this->post_selections_cpt = $post_selections_cpt;
		$this->html_renderer       = $html_renderer;
		$this->is_successful       = false;
	}

	public function get_message(): string {
		$result_message = Query_Arguments::get_string_for_non_action( 'resultMessage' );
		$result_message = esc_html( $result_message );
		$parts          = explode( ';', $result_message );

		$success_view_ids     = self::get_part_ids( $parts, 0 );
		$success_card_ids     = self::get_part_ids( $parts, 1 );
		$fail_view_unique_ids = self::get_part_ids( $parts, 2 );
		$fail_card_unique_ids = self::get_part_ids( $parts, 3 );

		return $this->get_result_message(
			$success_view_ids,
			$success_card_ids,
			$fail_view_unique_ids,
			$fail_card_unique_ids
		);
	}

	public function is_successful(): bool {
		return $this->is_successful;
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 */
	protected function get_result_message(
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): string {
		$summary = $this->get_summary(
			$success_view_ids,
			$success_card_ids,
			$fail_view_unique_ids,
			$fail_card_unique_ids
		);
		$tags    = $this->compose_tags(
			$summary,
			$success_view_ids,
			$success_card_ids,
			$fail_view_unique_ids,
			$fail_card_unique_ids
		);

		return $this->html_renderer->render_html( ...$tags );
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 */
	protected function get_summary(
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): string {
		$fail_views_count = count( $fail_view_unique_ids );
		$fail_cards_count = count( $fail_card_unique_ids );
		$is_success       = 0 === $fail_views_count && 0 === $fail_cards_count;

		if ( $is_success ) {
			$this->is_successful = true;

			return $this->get_success_summary( $success_view_ids, $success_card_ids );
		}

		return $this->get_failure_summary(
			$success_view_ids,
			$success_card_ids,
			$fail_view_unique_ids,
			$fail_card_unique_ids
		);
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 *
	 * @return Html_Node[]
	 */
	protected function compose_tags(
		string $summary,
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): array {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$layout_name           = $layout_labels->plural_name();
		$post_selection_name   = $post_selection_labels->plural_name();

		// translators: %s - plural name of the CPT.
		$imported_template = __( 'Imported %s', 'acf-views' );
		// translators: %s - plural name of the CPT.
		$wrong_template = __( 'Wrong %s', 'acf-views' );

		$views_label       = sprintf( $imported_template, $layout_name );
		$cards_label       = sprintf( $imported_template, $post_selection_name );
		$wrong_views_label = sprintf( $wrong_template, $layout_name );
		$wrong_cards_label = sprintf( $wrong_template, $post_selection_name );

		return array(
			$summary,
			tag( 'br' ),
			...self::imported_items_tags( $views_label, $success_view_ids ),
			...self::imported_items_tags( $cards_label, $success_card_ids ),
			...self::failed_items_tags( $wrong_views_label, $fail_view_unique_ids ),
			...self::failed_items_tags( $wrong_cards_label, $fail_card_unique_ids ),
		);
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 */
	protected function get_success_summary( array $success_view_ids, array $success_card_ids ): string {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$views_count           = count( $success_view_ids );
		$cards_count           = count( $success_card_ids );
		$views_name            = $layout_labels->item_s_name( $views_count );
		$cards_name            = $post_selection_labels->item_s_name( $cards_count );

		// translators: Successfully imported x Layout(s) and y Post Selection(s).
		$template = __( 'Successfully imported %1$d %2$s and %3$d %4$s.', 'acf-views' );

		return sprintf(
			$template,
			$views_count,
			$views_name,
			$cards_count,
			$cards_name
		);
	}

	/**
	 * @param string[] $success_view_ids
	 * @param string[] $success_card_ids
	 * @param string[] $fail_view_unique_ids
	 * @param string[] $fail_card_unique_ids
	 */
	protected function get_failure_summary(
		array $success_view_ids,
		array $success_card_ids,
		array $fail_view_unique_ids,
		array $fail_card_unique_ids
	): string {
		$layout_labels         = $this->layouts_cpt->labels();
		$post_selection_labels = $this->post_selections_cpt->labels();
		$success_views_count   = count( $success_view_ids );
		$success_cards_count   = count( $success_card_ids );
		$total_views_count     = $success_views_count + count( $fail_view_unique_ids );
		$total_cards_count     = $success_cards_count + count( $fail_card_unique_ids );
		$views_name            = $layout_labels->item_s_name( $success_views_count );
		$cards_name            = $post_selection_labels->item_s_name( $success_cards_count );

		// translators: Something went wrong. Imported x from y Layout(s) and x from y Post Selections.
		$template = __( 'Something went wrong. Imported %1$d from %2$d %3$s and %4$d from %5$d %6$s.', 'acf-views' );

		return sprintf(
			$template,
			$success_views_count,
			$total_views_count,
			$views_name,
			$success_cards_count,
			$total_cards_count,
			$cards_name
		);
	}

	/**
	 * @param string[] $post_ids
	 *
	 * @return Html_Node[]
	 */
	protected static function imported_items_tags( string $label, array $post_ids ): array {
		$has_ids = count( $post_ids ) > 0;

		if ( $has_ids ) {
			return self::compose_imported_items_tags( $label, $post_ids );
		}

		return array();
	}

	/**
	 * @param string[] $post_ids
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_imported_items_tags( string $label, array $post_ids ): array {
		$edit_links = array_map(
			static fn( $post_id ) => self::create_edit_link( (int) $post_id ),
			$post_ids
		);
		$links      = self::join_with_breaks( $edit_links );
		$heading    = sprintf( '%s:', $label );

		return array(
			tag( 'br' ),
			$heading,
			tag( 'br' ),
			tag( 'br' ),
			' ',
			...$links,
			'.',
			tag( 'br' ),
		);
	}

	/**
	 * @param string[] $unique_ids
	 *
	 * @return Html_Node[]
	 */
	protected static function failed_items_tags( string $label, array $unique_ids ): array {
		$has_ids = count( $unique_ids ) > 0;

		if ( $has_ids ) {
			$ids     = self::join_with_breaks( $unique_ids );
			$heading = sprintf( '%s: ', $label );

			return array(
				$heading,
				...$ids,
				'.',
				tag( 'br' ),
			);
		}

		return array();
	}

	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	protected static function join_with_breaks( array $nodes ): array {
		$result = array();

		foreach ( $nodes as $index => $node ) {
			if ( $index > 0 ) {
				$result[] = tag( 'br' );
			}

			$result[] = $node;
		}

		return $result;
	}

	/**
	 * @param string[] $parts
	 *
	 * @return string[]
	 */
	protected static function get_part_ids( array $parts, int $index ): array {
		$list      = string( $parts, $index );
		$is_filled = strlen( $list ) > 0;

		return $is_filled ?
			explode( ',', $list ) :
			array();
	}

	protected static function create_edit_link( int $post_id ): Html_Tag {
		$raw_link   = get_edit_post_link( $post_id );
		$edit_link  = string( $raw_link );
		$post_title = get_the_title( $post_id );

		$attributes = array(
			'href'   => $edit_link,
			'target' => '_blank',
		);

		return tag( 'a' )
			->attributes( $attributes )
			->content( $post_title );
	}
}
