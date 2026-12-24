<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * Clones the table items: the row link, the action itself and its result message.
 */
final class Item_Cloner {
	private Cpt_Table $cpt_table;
	private Cpt_Settings_Storage $cpt_settings_storage;
	private Html_Renderer $html_renderer;

	public function __construct(
		Cpt_Table $cpt_table,
		Cpt_Settings_Storage $cpt_settings_storage,
		Html_Renderer $html_renderer
	) {
		$this->cpt_table            = $cpt_table;
		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->html_renderer        = $html_renderer;
	}

	public function maybe_clone_item(): void {
		$clone_action = $this->get_action_clone();
		$post_id      = Query_Arguments::get_int_for_admin_action( $clone_action, 'bulk-posts' );
		$post         = 0 !== $post_id ?
			get_post( $post_id ) :
			null;
		$cpt_name     = $this->cpt_table->get_cpt_name();
		$is_cloneable = $post instanceof WP_Post &&
			$cpt_name === $post->post_type &&
			Avf_User::can_manage();

		if ( $is_cloneable ) {
			$this->clone_item( $post );
		}
	}

	public function maybe_show_item_cloned_message(): void {
		$action        = $this->get_action_cloned();
		$cloned_action = Query_Arguments::get_string_for_non_action( $action );
		$is_cloned     = strlen( $cloned_action ) > 0;

		if ( $is_cloned ) {
			$this->print_cloned_message();
		}
	}

	public function compose_clone_link( int $post_id ): string {
		$clone_action = $this->get_action_clone();
		$nonce        = wp_create_nonce( 'bulk-posts' );
		$query_args   = array(
			$clone_action => $post_id,
			'_wpnonce'    => $nonce,
		);
		$clone_link   = $this->cpt_table->get_tab_url( '', $query_args );
		$clone_label  = __( 'Clone', 'acf-views' );

		$tags = tag( 'a' )
			->attributes( array( 'href' => $clone_link ) )
			->content( $clone_label );

		return $this->html_renderer->render_html( $tags );
	}

	protected function get_action_clone(): string {
		$cpt_name = $this->cpt_table->get_cpt_name();

		return sprintf( '%s_clone', $cpt_name );
	}

	protected function get_action_cloned(): string {
		$cpt_name = $this->cpt_table->get_cpt_name();

		return sprintf( '%s_cloned', $cpt_name );
	}

	protected function clone_item( WP_Post $wp_post ): void {
		$origin_cpt_data = $this->cpt_settings_storage->get( $wp_post->post_name );
		$clone_label     = __( 'Clone', 'acf-views' );
		$title_parts     = array(
			$origin_cpt_data->title,
			$clone_label,
		);
		$title           = join( ' ', $title_parts );

		// 1. make the new instance
		$cpt_data = $this->cpt_settings_storage->create_new(
			'draft',
			$title,
			(int) $wp_post->post_author
		);

		if ( $cpt_data instanceof Cpt_Settings ) {
			$this->copy_item_data(
				$cpt_data,
				$origin_cpt_data,
				$title
			);
			$this->redirect_to_cloned();
		}
	}

	protected function copy_item_data( Cpt_Settings $cpt_data, Cpt_Settings $origin_cpt_data, string $title ): void {
		$new_unique_id = $cpt_data->get_unique_id();

		// 2. load all the data from the origin post
		$post_id      = $cpt_data->get_post_id();
		$field_values = $origin_cpt_data->getFieldValues();

		$cpt_data->load(
			$post_id,
			'',
			$field_values
		);

		// 3. restore the data that shouldn't be used from the origin post
		$cpt_data->unique_id = $new_unique_id;
		$cpt_data->title     = $title;

		// 4. save
		$this->cpt_settings_storage->save( $cpt_data );
	}

	protected function redirect_to_cloned(): void {
		$cloned_action = $this->get_action_cloned();
		$url           = $this->cpt_table->get_tab_url( '', array( $cloned_action => '1' ) );

		wp_safe_redirect( $url );
		exit;
	}

	protected function print_cloned_message(): void {
		$message = __( 'Item successfully cloned.', 'acf-views' );

		$paragraph = tag( 'p' )
			->content( $message );
		$tags      = tag( 'div' )
			->attributes( array( 'class' => 'notice notice-success' ) )
			->content( $paragraph );

		$this->html_renderer->print_html( $tags );
	}
}
