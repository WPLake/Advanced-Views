<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Color_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;

final class Color_Picker_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();
		$field_context = $markup_field_data->get_context();
		$field_meta    = $field_context->get_field_meta();
		$return_format = $field_meta->get_return_format();

		if ( 'string' === $return_format ) {
			$var = $token_factory
				->variable( $field_id )
				->add_item_path( Markup_Field::VALUE );

			return array(
				$var,
			);
		}

		$statements = self::get_channel_statements( $field_id, $markup_field_data );
		$channels   = join( ';', $statements );
		$rgba       = sprintf( 'rgba(%s)', $channels );

		return array( raw_html( $rgba ) );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return true;
	}

	public function get_custom_field_wrapper_tag(): string {
		return 'p';
	}

	/**
	 * @return string[]
	 */
	protected static function get_channel_statements( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$channels = array(
			Color_Picker_Field::RED,
			Color_Picker_Field::GREEN,
			Color_Picker_Field::BLUE,
			Color_Picker_Field::ALPHA,
		);

		$statements = array();

		foreach ( $channels as $channel ) {
			$channel_var  = $token_factory
				->variable( $field_id )
				->add_item_path( $channel );
			$statements[] = $channel_var->get_statement();
		}

		return $statements;
	}
}
