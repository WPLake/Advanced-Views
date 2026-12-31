<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Selection;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Query_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Context_Container_Base;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context_Container;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Post_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Entity\Entity_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Entity\Order_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Entity\Pagination_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Field_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Value\Meta_Date_Resolver;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Meta_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Value\Meta_Value_Resolver;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Taxonomy\Taxonomy_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Taxonomy\Term_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Taxonomy\Term_Value_Resolver;
use function Org\Wplake\Advanced_Views\Utils\flat_map;

class Selection_Query_Builder implements Post_Query_Builder, Query_Context_Container {
	use Context_Container_Base {
		Context_Container_Base::set_query_context as protected set_context;
	}

	private Field_Provider_Cluster $provider_cluster;
	/**
	 * @var Post_Query_Builder[]
	 */
	private array $query_builders;
	/**
	 * @var Query_Context_Container[]
	 */
	private array $context_containers;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster   = $provider_cluster;
		$this->context_containers = array();
		$this->query_builders     = array();

		$this->add_query_builder( new Entity_Query_Builder() )
			->add_query_builder( new Order_Query_Builder( $this->provider_cluster ) )
			->add_taxonomy_builder()
			->add_meta_builder()
			->add_pagination_builder();
	}

	public function build_post_query( Query_Settings $selection_settings ): array {
		return flat_map(
			$this->query_builders,
			fn( Post_Query_Builder $query_builder ) =>  $query_builder->build_post_query( $selection_settings )
		);
	}

	/**
	 * Pro passes the found posts through the Selection's controller.
	 *
	 * @param int[] $post_ids
	 *
	 * @return int[]
	 */
	public function filter_post_ids( Query_Settings $selection_settings, array $post_ids ): array {
		return $post_ids;
	}

	public function set_query_context( Query_Context $context ): void {
		$this->set_context( $context );

		foreach ( $this->context_containers as $container ) {
			$container->set_query_context( $context );
		}
	}

	protected function add_taxonomy_builder(): self {
		$value_resolver = $this->create_term_value_resolver();

		$term_query_builder = new Term_Query_Builder( $value_resolver );
		$taxonomy_builder   = new Taxonomy_Query_Builder( $term_query_builder );

		$this->add_context_container( $value_resolver )
			->add_query_builder( $taxonomy_builder );

		return $this;
	}

	protected function add_meta_builder(): self {
		$field_builder = new Field_Query_Builder( $this->provider_cluster, $this->create_meta_value_resolver() );
		$meta_builder  = new Meta_Query_Builder( $field_builder );

		return $this->add_query_builder( $meta_builder );
	}

	protected function create_term_value_resolver(): Term_Value_Resolver {
		return new Term_Value_Resolver( $this->provider_cluster );
	}

	protected function create_meta_value_resolver(): Meta_Value_Resolver {
		$date_resolver  = new Meta_Date_Resolver( $this->provider_cluster );
		$value_resolver = new Meta_Value_Resolver( $date_resolver );

		$this->add_context_container( $value_resolver );

		return $value_resolver;
	}

	protected function add_pagination_builder(): self {
		$pagination_query_builder = new Pagination_Query_Builder();

		$this->add_context_container( $pagination_query_builder )
			->add_query_builder( $pagination_query_builder );

		return $this;
	}

	protected function add_query_builder( Post_Query_Builder $query_builder ): self {
		$this->query_builders[] = $query_builder;

		return $this;
	}

	protected function add_context_container( Query_Context_Container $container ): self {
		$this->context_containers[] = $container;

		return $this;
	}

	protected function get_provider_cluster(): Field_Provider_Cluster {
		return $this->provider_cluster;
	}
}
