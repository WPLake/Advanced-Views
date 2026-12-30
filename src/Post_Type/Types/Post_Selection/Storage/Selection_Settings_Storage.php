<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;

defined( 'ABSPATH' ) || exit;

final class Selection_Settings_Storage extends Cpt_Settings_Storage {
	protected Post_Selection_Settings $card_data;
	/**
	 * @var array<string,Post_Selection_Settings>
	 */
	private array $items;

	public function __construct(
		Logger $logger,
		Field_File_Store $file_store,
		Post_Selection_Fs_Fields $post_selection_fs_fields,
		Item_Index $item_index,
		Derived_File_Composer $derived_file_composer,
		Post_Selection_Settings $post_selection_settings
	) {
		parent::__construct(
			$logger,
			$file_store,
			$post_selection_fs_fields,
			$item_index,
			$derived_file_composer
		);

		$this->items = array();

		$this->card_data = $post_selection_settings;
	}

	public function replace( string $unique_id, Cpt_Settings $cpt_settings ): void {
		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			$this->items[ $unique_id ] = $cpt_settings;
		}
	}

	public function reset_cache(): self {
		$this->items = array();

		$this->reset_item_lists();

		return $this;
	}

	/**
	 * @throws Exception
	 */
	public function get(
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): Post_Selection_Settings {
		if ( key_exists( $unique_id, $this->items ) ) {
			return $this->items[ $unique_id ];
		}

		$card_data = $this->card_data->getDeepClone();

		$this->load(
			$card_data,
			$unique_id,
			$is_force_from_db,
			$is_force_from_fs
		);

		// only cache existing items.
		if ( $card_data->isLoaded() ) {
			$this->items[ $unique_id ] = $card_data;
		}

		return $card_data;
	}

	public function create_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): ?Post_Selection_Settings {
		$unique_id = $this->make_new(
			$post_status,
			$title,
			$author_id,
			$unique_id
		);

		$is_created = strlen( $unique_id ) > 0;

		return $is_created ?
			$this->get( $unique_id ) :
			null;
	}

	protected function get_unique_id_field_name(): string {
		return Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_UNIQUE_ID );
	}

	protected function get_title_field_name(): string {
		return Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_TITLE );
	}
}
