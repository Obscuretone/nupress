<?php
/**
 * JSON Schema API: shared functions for working with JSON Schema.
 *
 * @package WordPress
 * @subpackage JSON_Schema
 * @since 7.1.0
 */

/**
 * Gets the JSON Schema keywords allowed for a given schema profile.
 *
 * Use this when preparing a schema that will be consumed outside of
 * WordPress's server-side validation, such as by REST clients, frontend code,
 * or AI providers.
 *
 * The 'rest-api' profile returns the subset of JSON Schema draft-04 keywords
 * that the REST API has historically exposed. The 'draft-04' profile preserves
 * the larger draft-04 vocabulary used by clients that can consume standalone
 * schemas.
 *
 * Allowing a keyword to be exposed does not make WordPress validate or
 * sanitize values against it.
 *
 * @since 7.1.0
 *
 * @param string $schema_profile Optional. Name of the schema profile to get keywords for.
 *                               Accepts 'rest-api' or 'draft-04'. Any other value falls
 *                               back to the 'rest-api' profile. Default 'rest-api'.
 * @return string[] Allowed JSON Schema keywords.
 */
function wp_get_json_schema_allowed_keywords( string $schema_profile = 'rest-api' ): array {
	return WP_Json_Schema_Functions::wp_get_json_schema_allowed_keywords( $schema_profile );
}

/**
 * Prepares a JSON Schema for clients.
 *
 * Converts WordPress-specific schema conventions and removes unsupported
 * keywords so clients can interpret the schema using the selected profile.
 *
 * Applies the same preparation to nested schemas. Existing default values
 * are normalized according to their schemas so empty objects encode as `{}`
 * rather than `[]`, including within nested default values.
 *
 * @since 7.1.0
 *
 * @param array<string, mixed> $schema         The schema array.
 * @param string               $schema_profile Optional. Name of the schema profile
 *                                             whose keywords should be preserved.
 *                                             Default 'draft-04'.
 * @return array<string, mixed> The prepared schema.
 */
function wp_prepare_json_schema_for_client( array $schema, string $schema_profile = 'draft-04' ): array {
	return WP_Json_Schema_Functions::wp_prepare_json_schema_for_client( $schema, $schema_profile );
}

/**
 * Prepares a JSON Schema for clients using a given keyword lookup.
 *
 * Normalizes schema conventions and default values throughout nested schemas
 * while retaining only the allowed keywords.
 *
 * @since 7.1.0
 * @access private
 *
 * @param array<string, mixed> $schema           The schema array.
 * @param array<string, true>  $allowed_keywords Lookup map of allowed JSON Schema keywords.
 * @return array<string, mixed> The prepared schema.
 */
function _wp_prepare_json_schema_for_client_with_allowed_keywords( array $schema, array $allowed_keywords ): array {
	return WP_Json_Schema_Functions::_wp_prepare_json_schema_for_client_with_allowed_keywords( $schema, $allowed_keywords );
}

/**
 * Prepares a value for JSON encoding according to its schema.
 *
 * Preserves the distinction between JSON objects and arrays by converting
 * empty PHP arrays to objects where the schema identifies them as objects.
 * Nested properties and items are prepared according to their schemas.
 * Empty arrays remain arrays when a matching schema allows them.
 *
 * Prepares the representation of existing values without inserting defaults
 * or performing full JSON Schema validation.
 *
 * @since 7.2.0
 *
 * @param mixed                $value  The value to prepare.
 * @param array<string, mixed> $schema The schema describing the value.
 * @return mixed The value prepared for JSON encoding.
 */
function wp_prepare_json_value_for_client( $value, array $schema ) {
	return WP_Json_Schema_Functions::wp_prepare_json_value_for_client( $value, $schema );
}

/**
 * Determines whether a value matches a JSON Schema through a given type.
 *
 * Combining schemas must have a matching branch that allows the requested type.
 * Finding the type in one branch and validating the value against another branch
 * is not sufficient.
 *
 * @since 7.2.0
 * @access private
 *
 * @param mixed                $value  The value to validate.
 * @param array<string, mixed> $schema The schema to inspect.
 * @param string               $type   The type to match.
 * @return bool Whether the value matches the schema through the requested type.
 */
function _wp_json_schema_matches_type( $value, array $schema, string $type ): bool {
	return WP_Json_Schema_Functions::_wp_json_schema_matches_type( $value, $schema, $type );
}
