<?php
/**
 * Speculative loading functions.
 *
 * @package WordPress
 * @subpackage Speculative Loading
 * @since 6.8.0
 */

/**
 * Returns the speculation rules configuration.
 *
 * @since 6.8.0
 * @since 7.1.0 The `WP_SPECULATIVE_LOADING_DEFAULT_MODE` and `WP_SPECULATIVE_LOADING_DEFAULT_EAGERNESS` constants and
 *              environment variables can now specify the default mode and eagerness, respectively.
 *
 * @see wp_get_speculation_rules_default_configuration()
 *
 * @return array<string, string>|null Associative array with 'mode' and 'eagerness' keys, or null if speculative
 *                                    loading is disabled.
 * @phpstan-return array{
 *     mode: 'prefetch'|'prerender',
 *     eagerness: 'conservative'|'moderate'|'eager',
 * }|null
 */
function wp_get_speculation_rules_configuration(): ?array {
	return WP_Speculative_Loading_Functions::wp_get_speculation_rules_configuration();
}

/**
 * Returns the default speculation rules configuration that the value 'auto' resolves to.
 *
 * WordPress Core defaults to a mode of 'prefetch' and an eagerness of 'conservative'. Hosting providers can override
 * either default by way of the `WP_SPECULATIVE_LOADING_DEFAULT_MODE` and `WP_SPECULATIVE_LOADING_DEFAULT_EAGERNESS`
 * constants or environment variables. This only changes what the 'auto' value resolves to, so a plugin which supplies
 * an explicit mode or eagerness via the {@see 'wp_speculation_rules_configuration'} filter continues to take
 * precedence.
 *
 * Note that an eagerness of 'immediate' is not permitted as a default, since WordPress does not allow it for the
 * document-level rules that it generates.
 *
 * @since 7.1.0
 * @access private
 *
 * @return array<string, string> Associative array with 'mode' and 'eagerness' keys.
 * @phpstan-return array{
 *     mode: 'prefetch'|'prerender',
 *     eagerness: 'conservative'|'moderate'|'eager',
 * }
 */
function wp_get_speculation_rules_default_configuration(): array {
	return WP_Speculative_Loading_Functions::wp_get_speculation_rules_default_configuration();
}

/**
 * Returns the value of a speculative loading override, as supplied by a constant or an environment variable.
 *
 * The constant takes precedence over the environment variable, consistent with {@see wp_get_environment_type()}.
 *
 * @since 7.1.0
 * @access private
 *
 * @param string $name Name of the constant and environment variable to look up.
 * @return string|null The override value, or null if neither is set.
 */
function wp_get_speculative_loading_override( string $name ): ?string {
	return WP_Speculative_Loading_Functions::wp_get_speculative_loading_override( $name );
}

/**
 * Returns the full speculation rules data based on the configuration.
 *
 * Plugins with features that rely on frontend URLs to exclude from prefetching or prerendering should use the
 * {@see 'wp_speculation_rules_href_exclude_paths'} filter to ensure those URL patterns are excluded.
 *
 * Additional speculation rules other than the default rule from WordPress Core can be provided by using the
 * {@see 'wp_load_speculation_rules'} action and amending the passed WP_Speculation_Rules object.
 *
 * @since 6.8.0
 * @access private
 *
 * @return WP_Speculation_Rules|null Object representing the speculation rules to use, or null if speculative loading
 *                                   is disabled in the current context.
 */
function wp_get_speculation_rules(): ?WP_Speculation_Rules {
	return WP_Speculative_Loading_Functions::wp_get_speculation_rules();
}

/**
 * Prints the speculation rules.
 *
 * For browsers that do not support speculation rules yet, the `script[type="speculationrules"]` tag will be ignored.
 *
 * @since 6.8.0
 * @access private
 */
function wp_print_speculation_rules(): void {
	WP_Speculative_Loading_Functions::wp_print_speculation_rules();
}
