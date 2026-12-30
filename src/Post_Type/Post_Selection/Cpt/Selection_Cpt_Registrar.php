<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt;

use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

class Selection_Cpt_Registrar extends Cpt {

	public function __construct(
		Selection_Cpt $plugin_cpt,
		Selection_Settings_Storage $post_selections_settings_storage,
		Html_Renderer $html_renderer
	) {
		parent::__construct( $plugin_cpt, $post_selections_settings_storage, $html_renderer );
	}

	/**
	 * @return string[]
	 */
	public static function get_description_sentences(): array {
		return array(
			__( 'Selection is a reusable query for any Post Type.', 'acf-views' ),
			__( 'To display matching posts add one or more Selections to any "Post" Layout shortcode.', 'acf-views' ),
		);
	}

	public function add_cpt(): void {
		$labels      = $this->plugin_cpt->labels();
		$plural_name = $labels->plural_name();

		list( $query_summary, $layout_summary ) = self::get_description_sentences();

		$line_break     = tag( 'br' );
		$description    = $this->html_renderer->render_html( $query_summary, $line_break, $layout_summary );
		$description   .= $this->get_storage_label();

		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();
		$menu_slug       = sprintf( 'edit.php?post_type=%s', $layout_cpt_name );

		$cpt_args = array(
			'label'        => $plural_name,
			'description'  => $description,
			'labels'       => $this->get_labels(),
			'show_in_menu' => $menu_slug,
			'menu_icon'    => 'dashicons-layout',
		);

		$this->register_cpt( $cpt_args );
	}

	/**
	 * @param array<string,array<int,string>> $messages
	 *
	 * @return array<string,array<int,string>>
	 */
	public function replace_post_updated_message( array $messages ): array {
		global $post;

		$scheduled_message = self::get_scheduled_message( $post->post_date );
		$restored_message  = self::get_restored_message();
		$cpt_name          = $this->get_cpt_name();

		$messages[ $cpt_name ] = array(
			0  => '', // Unused. Messages start at index 1.
			1  => __( 'Card updated.', 'acf-views' ),
			2  => __( 'Custom field updated.', 'acf-views' ),
			3  => __( 'Custom field deleted.', 'acf-views' ),
			4  => __( 'Card updated.', 'acf-views' ),
			5  => $restored_message,
			6  => __( 'Card published.', 'acf-views' ),
			7  => __( 'Card saved.', 'acf-views' ),
			8  => __( 'Card submitted.', 'acf-views' ),
			9  => $scheduled_message,
			10 => __( 'Card draft updated.', 'acf-views' ),
		);

		return $messages;
	}

	protected static function get_scheduled_message( string $post_date ): string {
		$timestamp = strtotime( $post_date );
		$date      = date_i18n( 'M j, Y @ G:i', $timestamp );
		$label     = __( 'Card scheduled for:', 'acf-views' );

		return sprintf( '%1$s <strong>%2$s</strong>', $label, $date );
	}

	protected static function get_restored_message(): string {
		$revision_id = Query_Arguments::get_int_for_non_action( 'revision' );

		if ( 0 !== $revision_id ) {
			$label    = __( 'Card restored to revision from', 'acf-views' );
			$revision = wp_post_revision_title( $revision_id, false );

			return sprintf( '%1$s %2$s', $label, $revision );
		}

		return '';
	}
}
