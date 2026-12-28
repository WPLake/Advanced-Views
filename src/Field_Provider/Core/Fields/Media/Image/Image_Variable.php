<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Field_Types\Image_Field_Type;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;

defined( 'ABSPATH' ) || exit;

final class Image_Variable implements Image_Field_Type, Field_Variable_Provider {
	const ALT         = 'alt';
	const DESCRIPTION = 'description';
	const SRCSET      = 'srcset';
	const SIZES       = 'sizes';
	const DECODING    = 'decoding';
	const LOADING     = 'loading';
	const SVG_CONTENT = 'svg_content';
	const ID          = 'id';

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value->get_context()->get_field_settings();

		$args = array(
			Image_Field_Type::WIDTH       => 0,
			Image_Field_Type::HEIGHT      => 0,
			Markup_Field::VALUE       => '',
			self::ALT         => '',
			Image_Field_Type::CAPTION     => '',
			self::DESCRIPTION => '',
			self::SRCSET      => '',
			self::SIZES       => '',
			self::DECODING    => 'async',
			self::LOADING     => 'lazy',
			Image_Field_Type::FULL_SIZE   => '',
			self::SVG_CONTENT => '',
			// for cases when image is used inside a gallery,
			// it allows to get image meta fields (using another View shortcode).
			self::ID          => 0,
		);

		$is_size_set = strlen( $field_settings->image_size ) > 0;
		$image_size  = $is_size_set ?
			$field_settings->image_size :
			'full';

		$raw_value     = $field_value->get_value();
		$attachment_id = is_numeric( $raw_value ) ?
			(int) $raw_value :
			0;

		$image_data = self::get_image_data( $attachment_id, $image_size );
		$image_src  = $image_data[0] ?? '';
		$is_found   = strlen( $image_src ) > 0;

		if ( $is_found ) {
			$image_args = self::compose_image_variables( $attachment_id, $image_data );

			return array_merge( $args, $image_args );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Image_Field_Type::WIDTH       => 0,
			Image_Field_Type::HEIGHT      => 0,
			Markup_Field::VALUE       => '',
			self::ALT         => '',
			Image_Field_Type::CAPTION     => '',
			self::DESCRIPTION => '',
			self::SRCSET      => '',
			self::SIZES       => '',
			self::DECODING    => 'async',
			self::LOADING     => 'lazy',
			Image_Field_Type::FULL_SIZE   => '',
			self::ID          => 0,
			self::SVG_CONTENT => '',
		);

		return array_merge(
			$args,
			array(
				Image_Field_Type::WIDTH       => 1,
				Image_Field_Type::HEIGHT      => 1,
				Markup_Field::VALUE       => 'https://wordpress.org/',
				self::ALT         => 'wordpress.org',
				Image_Field_Type::CAPTION     => 'wp.org screenshot',
				self::DESCRIPTION => 'wp.org screenshot',
				self::SRCSET      => 'https://wordpress.org/ 1w',
				self::SIZES       => '(max-width: 1px) 1vw',
				Image_Field_Type::FULL_SIZE   => 'https://wordpress.org/',
				self::SVG_CONTENT => '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"></svg>',
			)
		);
	}

	/**
	 * @return array{0?: string, 1?: int, 2?: int, 3?: bool}
	 */
	protected static function get_image_data( int $attachment_id, string $image_size ): array {
		$image_data = 0 !== $attachment_id ?
			wp_get_attachment_image_src( $attachment_id, $image_size ) :
			false;

		return is_array( $image_data ) ?
			$image_data :
			array();
	}

	/**
	 * @param array{0?: string, 1?: int, 2?: int, 3?: bool} $image_data
	 *
	 * @return array<string, mixed>
	 */
	protected static function compose_image_variables( int $attachment_id, array $image_data ): array {
		$image_src = $image_data[0] ?? '';
		$width     = $image_data[1] ?? 0;
		$height    = $image_data[2] ?? 0;

		$alt         = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		$is_alt_text = is_string( $alt ) || is_numeric( $alt );
		$full_size   = (string) wp_get_attachment_image_url( $attachment_id, 'full' );
		$caption     = get_post_field( 'post_excerpt', $attachment_id );
		$description = get_post_field( 'post_content', $attachment_id );
		$svg_content = self::get_svg_content( $attachment_id, $image_src );
		$srcset_args = self::get_srcset_variables( $attachment_id, $image_src, $width, $height );

		$image_args = array(
			self::ID          => $attachment_id,
			Image_Field_Type::WIDTH       => $width,
			Image_Field_Type::HEIGHT      => $height,
			Markup_Field::VALUE       => $image_src,
			self::ALT         => $is_alt_text ?
				$alt :
				'',
			Image_Field_Type::FULL_SIZE   => $full_size,
			Image_Field_Type::CAPTION     => $caption,
			self::DESCRIPTION => $description,
			self::SVG_CONTENT => $svg_content,
		);

		return array_merge( $image_args, $srcset_args );
	}

	protected static function get_svg_content( int $attachment_id, string $image_src ): string {
		$is_svg = is_int( strpos( $image_src, '.svg' ) );

		if ( $is_svg ) {
			return self::get_attachment_content( $attachment_id );
		}

		return '';
	}

	/**
	 * @return array<string, string>
	 */
	protected static function get_srcset_variables( int $attachment_id, string $image_src, int $width, int $height ): array {
		$image_meta = wp_get_attachment_metadata( $attachment_id );

		if ( is_array( $image_meta ) ) {
			$sizes_array = array(
				absint( $width ),
				absint( $height ),
			);

			return self::compose_srcset_variables(
				$attachment_id,
				$image_src,
				$sizes_array,
				$image_meta
			);
		}

		return array();
	}

	protected static function get_attachment_content( int $attachment_id ): string {
		$attached_file = (string) get_attached_file( $attachment_id );
		$is_filled     = strlen( $attached_file ) > 0;

		return $is_filled ?
			// @phpcs:ignore
			(string) file_get_contents( $attached_file ) :
			'';
	}

	/**
	 * @param array{int, int} $sizes_array
	 * @param mixed[] $image_meta
	 *
	 * @return array<string, string>
	 */
	protected static function compose_srcset_variables( int $attachment_id, string $image_src, array $sizes_array, array $image_meta ): array {
		$srcset = (string) wp_calculate_image_srcset(
			$sizes_array,
			$image_src,
			$image_meta,
			$attachment_id
		);
		$sizes  = (string) wp_calculate_image_sizes(
			$sizes_array,
			$image_src,
			$image_meta,
			$attachment_id
		);

		$is_complete = strlen( $srcset ) > 0 && strlen( $sizes ) > 0;

		return $is_complete ?
			array(
				self::SRCSET => $srcset,
				self::SIZES  => $sizes,
			) :
			array();
	}
}
