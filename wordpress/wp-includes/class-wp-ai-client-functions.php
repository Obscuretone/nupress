<?php
/**
 * Implements functions declared in ai-client.php.
 *
 * @package WordPress
 */

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Files\DTO\File;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;

class WP_Ai_Client_Functions {
	/** @see wp_supports_ai() */
	public static function wp_supports_ai(): bool {
		// Return early if AI is disabled by the current environment.
		if ( defined( 'WP_AI_SUPPORT' ) && ! WP_AI_SUPPORT ) {
			return false;
		}

		/**
		 * Filters whether the current request can use AI.
		 *
		 * This allows plugins and 3rd-party code to disable AI features on a per-request basis, or to even override explicit
		 * preferences defined by the site owner.
		 *
		 * @since 7.0.0
		 *
		 * @param bool $is_enabled Whether AI is available. Default to true.
		 */
		return (bool) apply_filters( 'wp_supports_ai', true );
	}

	/** @see wp_ai_client_prompt() */
	public static function wp_ai_client_prompt( $prompt = null ): WP_AI_Client_Prompt_Builder {
		return new WP_AI_Client_Prompt_Builder( AiClient::defaultRegistry(), $prompt );
	}

	/** @see wp_ai_client_embedding() */
	public static function wp_ai_client_embedding( ...$input ): WP_AI_Client_Embedding_Builder {
		/*
		 * A single list argument is a list of inputs. It cannot be a single input, since
		 * the only array input is a message part array shape, which is never a list.
		 */
		if ( 1 === count( $input ) && isset( $input[0] ) && is_array( $input[0] ) && array_is_list( $input[0] ) ) {
			$input = $input[0];
		}

		return new WP_AI_Client_Embedding_Builder( AiClient::defaultRegistry(), array() === $input ? null : $input );
	}
}
