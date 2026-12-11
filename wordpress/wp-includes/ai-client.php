<?php
/**
 * WordPress AI Client API.
 *
 * @package WordPress
 * @subpackage AI
 * @since 7.0.0
 */

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Files\DTO\File;
use WordPress\AiClient\Messages\DTO\Message;
use WordPress\AiClient\Messages\DTO\MessagePart;

/**
 * Returns whether AI features are supported in the current environment.
 *
 * @since 7.0.0
 *
 * @return bool Whether AI features are supported.
 */
function wp_supports_ai(): bool {
	return WP_Ai_Client_Functions::wp_supports_ai();
}

/**
 * Creates a new AI prompt builder using the default provider registry.
 *
 * This is the main entry point for generating AI content in WordPress. It returns
 * a fluent builder that can be used to configure and execute AI prompts.
 *
 * The prompt can be provided as a simple string for basic text prompts, or as more
 * complex types for advanced use cases like multi-modal content or conversation history.
 *
 * @since 7.0.0
 *
 * @param string|MessagePart|Message|array|list<string|MessagePart|array>|list<Message>|null $prompt Optional. Initial prompt content.
 *                                                                                                   A string for simple text prompts,
 *                                                                                                   a MessagePart or Message object for
 *                                                                                                   structured content, an array for a
 *                                                                                                   message array shape, or a list of
 *                                                                                                   parts or messages for multi-turn
 *                                                                                                   conversations. Default null.
 * @return WP_AI_Client_Prompt_Builder The prompt builder instance.
 */
function wp_ai_client_prompt( $prompt = null ): WP_AI_Client_Prompt_Builder {
	return WP_Ai_Client_Functions::wp_ai_client_prompt( $prompt );
}

/**
 * Creates a new AI embedding builder using the default provider registry.
 *
 * This is the main entry point for generating embeddings in WordPress. It returns
 * a fluent builder that can be used to configure and generate embedding vectors.
 *
 * Each input can be provided as a simple string for basic text inputs, or as more
 * complex types. Pass multiple arguments, or a single list of inputs, to embed
 * multiple inputs at once, each producing its own embedding vector.
 *
 * A model must be specified on the returned builder via `using_model()` or
 * `using_provider_model()`. Embedding vectors are only comparable to other
 * vectors produced by the same model, so no model is selected automatically.
 *
 * @since 7.2.0
 *
 * @param string|MessagePart|File|array ...$input Optional. Initial input(s) to embed.
 *                                                A string for simple text inputs,
 *                                                a MessagePart or File object for
 *                                                structured content, or an array for
 *                                                a message part array shape.
 *                                                Alternatively, a single list of any
 *                                                of these to embed multiple inputs.
 * @return WP_AI_Client_Embedding_Builder The embedding builder instance.
 */
function wp_ai_client_embedding( ...$input ): WP_AI_Client_Embedding_Builder {
	return WP_Ai_Client_Functions::wp_ai_client_embedding( ...$input );
}
