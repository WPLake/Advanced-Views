<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Hint;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Prompt_Hint_Composer {
	const CHAT_GPT_URL = 'https://chatgpt.com/';

	public static function compose_context_prefix(): string {
		// translators: %s: plugin name.
		$prefix_template = __( 'WordPress. %s plugin.', 'acf-views' );
		$plugin_name     = Plugin::get_name();

		return sprintf( $prefix_template, $plugin_name );
	}

	public static function compose_context_hint( string $context_key ): Html_Tag {
		$copy_link = self::compose_copy_link( $context_key );
		$chat_link = self::compose_chat_link();

		// translators: %1$s is the "context prompt" link, %2$s is the "ChatGPT" link.
		$sentence = __( 'Copy the %1$s and ask %2$s to make the change for you.', 'acf-views' );
		$tags     = array(
			'%1$s' => $copy_link,
			'%2$s' => $chat_link,
		);

		return self::compose_sentence( $sentence, $tags );
	}

	protected static function compose_copy_link( string $context_key ): Html_Tag {
		$copied_label = __( 'Copied', 'acf-views' );
		$attributes   = array(
			'href'              => '#',
			'data-context-link' => $context_key,
			'data-copied-label' => $copied_label,
		);
		$text         = __( 'context prompt', 'acf-views' );

		return tag( 'a' )
			->attributes( $attributes )
			->content( $text );
	}

	protected static function compose_chat_link(): Html_Tag {
		return tag( 'a' )
			->attributes(
				array(
					'href'   => self::CHAT_GPT_URL,
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				)
			)
			->content( 'ChatGPT' );
	}

	/**
	 * @param array<string,Html_Tag> $tags placeholder => tag
	 */
	protected static function compose_sentence( string $sentence, array $tags ): Html_Tag {
		$parts = self::split_sentence( $sentence );
		$nodes = array_map(
			fn( $part ) => $tags[ string( $part ) ] ?? string( $part ),
			$parts
		);

		return tag( 'span' )
			->content( ...$nodes );
	}

	/**
	 * @return mixed[] the text pieces and the placeholders, in order
	 */
	protected static function split_sentence( string $sentence ): array {
		return (array) preg_split(
			'/(%\d\$s)/',
			$sentence,
			-1,
			PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
		);
	}
}
