<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Git;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Item_Folders;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Api_Interface;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use WP_Post;

abstract class Git_Meta_Box extends Actor_Base implements Actor, State_Context_Provider {

	const NONCE_PUSH = 'av-git-item-push';
	const BOX_ID     = 'acf-views_gitlab_repositories';

	private Settings_Storage $settings;
	private string $cpt_name;
	private Cpt_Settings_Storage $cpt_settings_storage;
	private Git_Api_Interface $git_api;
	/**
	 * Used to avoid potential recursion (if user made the recursion setup)
	 *
	 * @var array<string, bool>
	 */
	private array $pushing_unique_ids;
	private Plugin_Meta $plugin_meta;
	protected Html_Renderer $html_renderer;

	public function __construct(
		Plugin_Cpt $cpt,
		Settings_Storage $settings,
		Cpt_Settings_Storage $cpt_settings_storage,
		Git_Api_Interface $git_api,
		Plugin_Meta $plugin_meta,
		Html_Renderer $html_renderer
	) {
		$this->cpt_name             = $cpt->cpt_name();
		$this->settings             = $settings;
		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->git_api              = $git_api;
		$this->pushing_unique_ids   = array();
		$this->plugin_meta          = $plugin_meta;
		$this->html_renderer        = $html_renderer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		if ( $route_detector->is_cpt_admin_route( $this->cpt_name, Route_Detector::CPT_EDIT ) ) {
			// for feature-promotion, show the meta-box even there are no set repositories.
			self::add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		}

		if ( wp_doing_ajax() ) {
			$ajax_action = sprintf( 'wp_ajax_acf-views__git_meta_box_%s', $this->cpt_name );

			self::add_action( $ajax_action, array( $this, 'push_item_ajax' ) );
		}
	}

	public function add_meta_box(): void {
		// for feature-promotion, show the meta-box even there are no set repositories.
		$title = __( 'Cross-installation Library', 'acf-views' );

		add_meta_box(
			self::BOX_ID,
			$title,
			fn( ?WP_Post $post ) => $this->print_git_box( $post ),
			array( $this->cpt_name ),
			'side'
		);
	}

	public function print_git_box( ?WP_Post $post ): void {
		if ( Cpt_Meta_Boxes::is_published( $post ) ) {
			$this->print_git_lab_repositories_meta_box();

			return;
		}

		$message = Cpt_Meta_Boxes::unpublished_message();

		echo esc_html( $message );
	}

	public function get_state_context( WP_Post $post ): array {
		$html     = $this->get_git_box_html( $post );
		$selector = Element_Selector::resolve_box_selector( self::BOX_ID );

		return array(
			'elements' => array(
				$selector => $html,
			),
		);
	}

	public function push_item_ajax(): void {
		$message = $this->get_ajax_push_message();

		echo esc_html( $message );
		exit;
	}

	protected function get_git_box_html( WP_Post $post ): string {
		ob_start();
		$this->print_git_box( $post );

		return (string) ob_get_clean();
	}

	protected function get_ajax_push_message(): string {
		$post_id          = Query_Arguments::get_int_for_admin_action(
			'_postId',
			self::NONCE_PUSH,
			'post'
		);
		$repository_id    = Query_Arguments::get_string_for_admin_action(
			'_repositoryId',
			self::NONCE_PUSH,
			'post'
		);
		$with_groups_flag = Query_Arguments::get_string_for_admin_action(
			'_isWithMetaGroups',
			self::NONCE_PUSH,
			'post'
		);

		$is_with_meta_groups = '1' === $with_groups_flag;

		return $this->get_push_message(
			$post_id,
			$repository_id,
			$is_with_meta_groups
		);
	}

	protected function print_git_lab_repositories_meta_box(): void {
		$tags = $this->compose_git_box();

		$this->html_renderer->print_html( $tags );
	}

	protected function compose_git_box(): Html_Tag {
		$intro        = self::compose_intro();
		$nonce        = self::compose_nonce();
		$repositories = $this->compose_repositories();
		$with_fields  = self::compose_with_fields();
		$reminder     = self::compose_save_reminder();
		$button       = self::compose_button();

		$line_break = tag( 'br' );
		$attributes = array(
			'class' => 'av-git-meta-box',
			'style' => array( 'transition' => 'all .3s ease' ),
		);

		return tag( 'av-git-meta-box' )
			->attributes( $attributes )
			->content(
				$intro,
				$nonce,
				$repositories,
				$line_break,
				$line_break,
				$with_fields,
				$line_break,
				$reminder,
				$button
			);
	}

	/**
	 * @return array<string|int, string>
	 */
	protected function get_export_fs_field_values( Cpt_Settings $cpt_settings, bool $is_with_meta_groups ): array {
		// derived files shouldn't be included.
		return $this->cpt_settings_storage
			->get_fs_fields()
			->get_data_file_values( $cpt_settings );
	}

	abstract protected function push_related_cpt_data_items(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool;

	protected function push_cpt_data(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool {
		// set plugin version to be included in the data.json file.
		$cpt_settings->plugin_version = $this->plugin_meta->get_version();

		$fs_field_values = $this->get_export_fs_field_values( $cpt_settings, $is_with_meta_groups );

		// reset plugin version (we don't need it for instances outside of Git repository).
		$cpt_settings->plugin_version = '';

		$short_unique_id = $cpt_settings->get_unique_id( true );
		$fs_title        = Item_Folders::get_fs_title( $cpt_settings->title );

		return $this->git_api->push(
			$repository_id,
			$access_token,
			$this->cpt_name,
			$short_unique_id,
			$fs_title,
			$fs_field_values
		);
	}

	protected function push_cpt_data_with_all_related_items(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool {
		$unique_id = $cpt_settings->get_unique_id();

		// avoid recursion (only if the user made the recursion setup).
		$is_new_item = ! key_exists( $unique_id, $this->pushing_unique_ids );

		if ( $is_new_item ) {
			return $this->push_new_item(
				$cpt_settings,
				$repository_id,
				$access_token,
				$is_with_meta_groups
			);
		}

		return false;
	}

	protected function push_new_item(
		Cpt_Settings $cpt_settings,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): bool {
		$is_pushed = $this->push_cpt_data(
			$cpt_settings,
			$repository_id,
			$access_token,
			$is_with_meta_groups
		);

		if ( $is_pushed ) {
			$unique_id = $cpt_settings->get_unique_id();

			$this->pushing_unique_ids[ $unique_id ] = true;

			$is_successful = $this->push_related_cpt_data_items(
				$cpt_settings,
				$repository_id,
				$access_token,
				$is_with_meta_groups
			);

			unset( $this->pushing_unique_ids[ $unique_id ] );

			return $is_successful;
		}

		return false;
	}

	protected function get_push_message( int $post_id, string $repository_id, bool $is_with_meta_groups ): string {
		$can_manage        = Avf_User::can_manage();
		$is_repository_set = strlen( $repository_id ) > 0;

		$is_permitted = 0 !== $post_id &&
			$is_repository_set &&
			$can_manage;

		if ( $is_permitted ) {
			return $this->push_post(
				$post_id,
				$repository_id,
				$is_with_meta_groups
			);
		}

		return __( 'Error!', 'acf-views' );
	}

	protected function push_post( int $post_id, string $repository_id, bool $is_with_meta_groups ): string {
		$post            = get_post( $post_id );
		$post_type       = $post->post_type ?? '';
		$repository_info = $this->settings->get_git_repository_info_by_id( $repository_id );

		$is_valid = $this->cpt_name === $post_type &&
			is_array( $repository_info );

		if ( $is_valid ) {
			$unique_id = $post->post_name ?? '';

			return $this->push_item(
				$unique_id,
				$repository_info['id'],
				$repository_info['accessToken'],
				$is_with_meta_groups
			);
		}

		return __( 'Error!', 'acf-views' );
	}

	protected function push_item(
		string $unique_id,
		string $repository_id,
		string $access_token,
		bool $is_with_meta_groups
	): string {
		$cpt_data  = $this->cpt_settings_storage->get( $unique_id );
		$is_pushed = $this->push_cpt_data_with_all_related_items(
			$cpt_data,
			$repository_id,
			$access_token,
			$is_with_meta_groups
		);

		return $is_pushed ?
			__( 'Pushed!', 'acf-views' ) :
			__( 'Failed!', 'acf-views' );
	}

	protected function compose_repositories(): Html_Tag {
		$option_chains     = $this->compose_repository_options();
		$placeholder_label = __( 'Select repository', 'acf-views' );

		$placeholder_option = tag( 'option' )
			->attributes( array( 'value' => '' ) )
			->content(
				$placeholder_label
			);

		return tag( 'select' )
			->attributes(
				array(
					'name'     => '_git-repo',
					'required' => true,
				)
			)
			->content(
				$placeholder_option,
				...$option_chains
			);
	}

	/**
	 * @return Html_Tag[]
	 */
	protected function compose_repository_options(): array {
		$create_option = static function ( array $git_repository ): Html_Tag {
			return tag( 'option' )
				->attributes( array( 'value' => $git_repository['id'] ) )
				->content(
					$git_repository['name']
				);
		};

		$git_repositories = $this->settings->get_git_repositories();

		return array_map( $create_option, $git_repositories );
	}

	protected static function compose_intro(): Html_Tag {
		$intro_text = __( 'Besides manual item import/export, you can create your own', 'acf-views' );
		$link_label = __( 'cross-installation Git library', 'acf-views' );
		$intro      = sprintf( '%s ', $intro_text );

		$docs_link = tag( 'a' )
			->attributes(
				array(
					'target' => '_blank',
					'href'   => 'https://wplake.gitbook.io/advanced-views/features/workflow/cross-installation-components',
				)
			)
			->content(
				$link_label
			);

		return tag( 'p' )
			->content(
				$intro,
				$docs_link,
				'.'
			);
	}

	protected static function compose_nonce(): Html_Tag {
		$nonce = wp_create_nonce( self::NONCE_PUSH );

		return tag( 'input' )
			->attributes(
				array(
					'type'  => 'hidden',
					'name'  => '_av-nonce',
					'value' => $nonce,
				)
			);
	}

	protected static function compose_with_fields(): Html_Tag {
		$label_text = __( 'Include related Meta groups', 'acf-views' );

		$label = tag( 'label' )
			->attributes( array( 'for' => 'av_git-repo-with-fields' ) )
			->content(
				$label_text
			);

		$checkbox = tag( 'input' )
			->attributes(
				array(
					'type' => 'checkbox',
					'name' => '_git-repo-with-fields',
					'id'   => 'av_git-repo-with-fields',
				)
			);

		$attributes = array(
			'style' => array(
				'display'     => 'flex',
				'align-items' => 'center',
			),
		);

		return tag( 'div' )
			->attributes( $attributes )
			->content(
				$checkbox,
				$label
			);
	}

	protected static function compose_save_reminder(): Html_Tag {
		$note = __( 'Note: all changes must be already saved.', 'acf-views' );

		return tag( 'p' )
			->content(
				$note
			);
	}

	protected static function compose_button(): Html_Tag {
		$button_label = __( 'Push to the repository', 'acf-views' );

		return tag( 'button' )
			->attributes( array( 'class' => 'button button-primary button-large' ) )
			->content(
				$button_label
			);
	}
}
