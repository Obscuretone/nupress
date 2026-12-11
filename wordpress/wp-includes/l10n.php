<?php
/**
 * Core Translation API
 *
 * @package WordPress
 * @subpackage i18n
 * @since 1.2.0
 */

require_once __DIR__ . '/autoload.php';

/**
 * Retrieves the current locale.
 *
 * If the locale is set, then it will filter the locale in the {@see 'locale'}
 * filter hook and return the value.
 *
 * If the locale is not set already, then the WPLANG constant is used if it is
 * defined. Then it is filtered through the {@see 'locale'} filter hook and
 * the value for the locale global set and the locale is returned.
 *
 * The process to get the locale should only be done once, but the locale will
 * always be filtered using the {@see 'locale'} hook.
 *
 * @since 1.5.0
 *
 * @global string $locale           The current locale.
 * @global string $wp_local_package Locale code of the package.
 *
 * @return string The locale of the blog or from the {@see 'locale'} hook.
 */
function get_locale() {
	global $locale, $wp_local_package;

	return WP_L10n_Functions::get_locale( $locale, $wp_local_package );
}

/**
 * Retrieves the locale of a user.
 *
 * If the user has a locale set to a non-empty string then it will be
 * returned. Otherwise it returns the locale of get_locale().
 *
 * @since 4.7.0
 *
 * @param int|WP_User $user User's ID or a WP_User object. Defaults to current user.
 * @return string The locale of the user.
 */
function get_user_locale( $user = 0 ) {
	return WP_L10n_Functions::get_user_locale( $user );
}

/**
 * Determines the current locale desired for the request.
 *
 * @since 5.0.0
 *
 * @global string $pagenow          The filename of the current screen.
 * @global string $wp_local_package Locale code of the package.
 *
 * @return string The determined locale.
 */
function determine_locale() {
	global $pagenow, $wp_local_package, $locale;

	return WP_L10n_Functions::determine_locale( $pagenow, $_GET, $_COOKIE, $_REQUEST, $wp_local_package, $locale, $wp_local_package );
}

/**
 * Retrieves the translation of $text.
 *
 * If there is no translation, or the text domain isn't loaded, the original text is returned.
 *
 * *Note:* Don't use translate() directly, use __() or related functions.
 *
 * @since 2.2.0
 * @since 5.5.0 Introduced `gettext-{$domain}` filter.
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string Translated text.
 */
function translate( $text, $domain = 'default' ) {
	return WP_L10n_Functions::translate( $text, $domain );
}

/**
 * Removes last item on a pipe-delimited string.
 *
 * Meant for removing the last item in a string, such as 'Role name|User role'. The original
 * string will be returned if no pipe '|' characters are found in the string.
 *
 * @since 2.8.0
 *
 * @param string $text A pipe-delimited string.
 * @return string Either $text or everything before the last pipe.
 */
function before_last_bar( $text ) {
	return WP_L10n_Functions::before_last_bar( $text );
}

/**
 * Retrieves the translation of $text in the context defined in $context.
 *
 * If there is no translation, or the text domain isn't loaded, the original text is returned.
 *
 * *Note:* Don't use translate_with_gettext_context() directly, use _x() or related functions.
 *
 * @since 2.8.0
 * @since 5.5.0 Introduced `gettext_with_context-{$domain}` filter.
 *
 * @param string $text    Text to translate.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 * @return string Translated text on success, original text on failure.
 */
function translate_with_gettext_context( $text, $context, $domain = 'default' ) {
	return WP_L10n_Functions::translate_with_gettext_context( $text, $context, $domain );
}

/**
 * Retrieves the translation of $text.
 *
 * If there is no translation, or the text domain isn't loaded, the original text is returned.
 *
 * @since 2.1.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string Translated text.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function __( $text, $domain = 'default' ) {
	return WP_L10n_Functions::__( $text, $domain );
}

/**
 * Retrieves the translation of $text and escapes it for safe use in an attribute.
 *
 * If there is no translation, or the text domain isn't loaded, the original text is returned.
 *
 * @since 2.8.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string Translated text on success, original text on failure.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function esc_attr__( $text, $domain = 'default' ) {
	return WP_L10n_Functions::esc_attr__( $text, $domain );
}

/**
 * Retrieves the translation of $text and escapes it for safe use in HTML output.
 *
 * If there is no translation, or the text domain isn't loaded, the original text
 * is escaped and returned.
 *
 * @since 2.8.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string Translated text.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function esc_html__( $text, $domain = 'default' ) {
	return WP_L10n_Functions::esc_html__( $text, $domain );
}

/**
 * Displays translated text.
 *
 * @since 1.2.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function _e( $text, $domain = 'default' ) {
	return WP_L10n_Functions::_e( $text, $domain );
}

/**
 * Displays translated text that has been escaped for safe use in an attribute.
 *
 * Encodes `< > & " '` (less than, greater than, ampersand, double quote, single quote).
 * Will never double encode entities.
 *
 * If you need the value for use in PHP, use esc_attr__().
 *
 * @since 2.8.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function esc_attr_e( $text, $domain = 'default' ) {
	return WP_L10n_Functions::esc_attr_e( $text, $domain );
}

/**
 * Displays translated text that has been escaped for safe use in HTML output.
 *
 * If there is no translation, or the text domain isn't loaded, the original text
 * is escaped and displayed.
 *
 * If you need the value for use in PHP, use esc_html__().
 *
 * @since 2.8.0
 *
 * @param string $text   Text to translate.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $domain
 */
function esc_html_e( $text, $domain = 'default' ) {
	return WP_L10n_Functions::esc_html_e( $text, $domain );
}

/**
 * Retrieves translated string with gettext context.
 *
 * Quite a few times, there will be collisions with similar translatable text
 * found in more than two places, but with different translated context.
 *
 * By including the context in the pot file, translators can translate the two
 * strings differently.
 *
 * @since 2.8.0
 *
 * @param string $text    Text to translate.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 * @return string Translated context string without pipe.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string $domain
 */
function _x( $text, $context, $domain = 'default' ) {
	return WP_L10n_Functions::_x( $text, $context, $domain );
}

/**
 * Displays translated string with gettext context.
 *
 * @since 3.0.0
 *
 * @param string $text    Text to translate.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string $domain
 */
function _ex( $text, $context, $domain = 'default' ) {
	return WP_L10n_Functions::_ex( $text, $context, $domain );
}

/**
 * Translates string with gettext context, and escapes it for safe use in an attribute.
 *
 * If there is no translation, or the text domain isn't loaded, the original text
 * is escaped and returned.
 *
 * @since 2.8.0
 *
 * @param string $text    Text to translate.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 * @return string Translated text.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string $domain
 */
function esc_attr_x( $text, $context, $domain = 'default' ) {
	return WP_L10n_Functions::esc_attr_x( $text, $context, $domain );
}

/**
 * Translates string with gettext context, and escapes it for safe use in HTML output.
 *
 * If there is no translation, or the text domain isn't loaded, the original text
 * is escaped and returned.
 *
 * @since 2.9.0
 *
 * @param string $text    Text to translate.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 * @return string Translated text.
 *
 * @phpstan-param literal-string $text
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string $domain
 */
function esc_html_x( $text, $context, $domain = 'default' ) {
	return WP_L10n_Functions::esc_html_x( $text, $context, $domain );
}

/**
 * Translates and retrieves the singular or plural form based on the supplied number.
 *
 * Used when you want to use the appropriate form of a string based on whether a
 * number is singular or plural.
 *
 * Example:
 *
 *     printf( _n( '%s person', '%s people', $count, 'text-domain' ), number_format_i18n( $count ) );
 *
 * @since 2.8.0
 * @since 5.5.0 Introduced `ngettext-{$domain}` filter.
 *
 * @param string $single The text to be used if the number is singular.
 * @param string $plural The text to be used if the number is plural.
 * @param int    $number The number to compare against to use either the singular or plural form.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string The translated singular or plural form.
 *
 * @phpstan-param literal-string $single
 * @phpstan-param literal-string $plural
 * @phpstan-param literal-string $domain
 */
function _n( $single, $plural, $number, $domain = 'default' ) {
	return WP_L10n_Functions::_n( $single, $plural, $number, $domain );
}

/**
 * Translates and retrieves the singular or plural form based on the supplied number, with gettext context.
 *
 * This is a hybrid of _n() and _x(). It supports context and plurals.
 *
 * Used when you want to use the appropriate form of a string with context based on whether a
 * number is singular or plural.
 *
 * Example of a generic phrase which is disambiguated via the context parameter:
 *
 *     printf( _nx( '%s group', '%s groups', $people, 'group of people', 'text-domain' ), number_format_i18n( $people ) );
 *     printf( _nx( '%s group', '%s groups', $animals, 'group of animals', 'text-domain' ), number_format_i18n( $animals ) );
 *
 * @since 2.8.0
 * @since 5.5.0 Introduced `ngettext_with_context-{$domain}` filter.
 *
 * @param string $single  The text to be used if the number is singular.
 * @param string $plural  The text to be used if the number is plural.
 * @param int    $number  The number to compare against to use either the singular or plural form.
 * @param string $context Context information for the translators.
 * @param string $domain  Optional. Text domain. Unique identifier for retrieving translated strings.
 *                        Default 'default'.
 * @return string The translated singular or plural form.
 *
 * @phpstan-param literal-string $single
 * @phpstan-param literal-string $plural
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string $domain
 */
function _nx( $single, $plural, $number, $context, $domain = 'default' ) {
	return WP_L10n_Functions::_nx( $single, $plural, $number, $context, $domain );
}

/**
 * Registers plural strings in POT file, but does not translate them.
 *
 * Used when you want to keep structures with translatable plural
 * strings and use them later when the number is known.
 *
 * Example:
 *
 *     $message = _n_noop( '%s post', '%s posts', 'text-domain' );
 *     ...
 *     printf( translate_nooped_plural( $message, $count, 'text-domain' ), number_format_i18n( $count ) );
 *
 * @since 2.5.0
 *
 * @param string $singular Singular form to be localized.
 * @param string $plural   Plural form to be localized.
 * @param string $domain   Optional. Text domain. Unique identifier for retrieving translated strings.
 *                         Default null.
 * @return array {
 *     Array of translation information for the strings.
 *
 *     @type string      $0        Singular form to be localized. No longer used.
 *     @type string      $1        Plural form to be localized. No longer used.
 *     @type string      $singular Singular form to be localized.
 *     @type string      $plural   Plural form to be localized.
 *     @type null        $context  Context information for the translators.
 *     @type string|null $domain   Text domain.
 * }
 *
 * @phpstan-param literal-string $singular
 * @phpstan-param literal-string $plural
 * @phpstan-param literal-string|null $domain
 * @phpstan-return array{
 *     0: literal-string,
 *     1: literal-string,
 *     singular: literal-string,
 *     plural: literal-string,
 *     context: null,
 *     domain: literal-string|null,
 * }
 */
function _n_noop( $singular, $plural, $domain = null ) {
	return WP_L10n_Functions::_n_noop( $singular, $plural, $domain );
}

/**
 * Registers plural strings with gettext context in POT file, but does not translate them.
 *
 * Used when you want to keep structures with translatable plural
 * strings and use them later when the number is known.
 *
 * Example of a generic phrase which is disambiguated via the context parameter:
 *
 *     $messages = array(
 *          'people'  => _nx_noop( '%s group', '%s groups', 'people', 'text-domain' ),
 *          'animals' => _nx_noop( '%s group', '%s groups', 'animals', 'text-domain' ),
 *     );
 *     ...
 *     $message = $messages[ $type ];
 *     printf( translate_nooped_plural( $message, $count, 'text-domain' ), number_format_i18n( $count ) );
 *
 * @since 2.8.0
 *
 * @param string $singular Singular form to be localized.
 * @param string $plural   Plural form to be localized.
 * @param string $context  Context information for the translators.
 * @param string $domain   Optional. Text domain. Unique identifier for retrieving translated strings.
 *                         Default null.
 * @return array {
 *     Array of translation information for the strings.
 *
 *     @type string      $0        Singular form to be localized. No longer used.
 *     @type string      $1        Plural form to be localized. No longer used.
 *     @type string      $2        Context information for the translators. No longer used.
 *     @type string      $singular Singular form to be localized.
 *     @type string      $plural   Plural form to be localized.
 *     @type string      $context  Context information for the translators.
 *     @type string|null $domain   Text domain.
 * }
 *
 * @phpstan-param literal-string $singular
 * @phpstan-param literal-string $plural
 * @phpstan-param literal-string $context
 * @phpstan-param literal-string|null $domain
 * @phpstan-return array{
 *     0: literal-string,
 *     1: literal-string,
 *     2: literal-string,
 *     singular: literal-string,
 *     plural: literal-string,
 *     context: literal-string,
 *     domain: literal-string|null,
 * }
 */
function _nx_noop( $singular, $plural, $context, $domain = null ) {
	return WP_L10n_Functions::_nx_noop( $singular, $plural, $context, $domain );
}

/**
 * Translates and returns the singular or plural form of a string that's been registered
 * with _n_noop() or _nx_noop().
 *
 * Used when you want to use a translatable plural string once the number is known.
 *
 * Example:
 *
 *     $message = _n_noop( '%s post', '%s posts', 'text-domain' );
 *     ...
 *     printf( translate_nooped_plural( $message, $count, 'text-domain' ), number_format_i18n( $count ) );
 *
 * @since 3.1.0
 *
 * @param array  $nooped_plural {
 *     Array that is usually a return value from _n_noop() or _nx_noop().
 *
 *     @type string      $singular Singular form to be localized.
 *     @type string      $plural   Plural form to be localized.
 *     @type string|null $context  Context information for the translators.
 *     @type string|null $domain   Text domain.
 * }
 * @param int    $count         Number of objects.
 * @param string $domain        Optional. Text domain. Unique identifier for retrieving translated strings. If $nooped_plural contains
 *                              a text domain passed to _n_noop() or _nx_noop(), it will override this value. Default 'default'.
 * @return string Either $singular or $plural translated text.
 *
 * @phpstan-param array{
 *     singular: literal-string,
 *     plural: literal-string,
 *     context: literal-string|null,
 *     domain: literal-string|null,
 *     ...
 * } $nooped_plural
 * @phpstan-param literal-string $domain
 */
function translate_nooped_plural( $nooped_plural, $count, $domain = 'default' ) {
	return WP_L10n_Functions::translate_nooped_plural( $nooped_plural, $count, $domain );
}

/**
 * Loads a .mo file into the text domain $domain.
 *
 * If the text domain already exists, the translations will be merged. If both
 * sets have the same string, the translation from the original value will be taken.
 *
 * On success, the .mo file will be placed in the $l10n global by $domain
 * and will be a MO object.
 *
 * @since 1.5.0
 * @since 6.1.0 Added the `$locale` parameter.
 *
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n                   An array of all currently loaded text domains.
 * @global array<string, true>                                 $l10n_unloaded          An array of all text domains that have been unloaded again.
 * @global WP_Textdomain_Registry                              $wp_textdomain_registry WordPress Textdomain Registry.
 *
 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
 * @param string $mofile Path to the .mo file.
 * @param string $locale Optional. Locale. Default is the current locale.
 * @return bool True on success, false on failure.
 */
function load_textdomain( $domain, $mofile, $locale = null ) {
	global $l10n, $l10n_unloaded, $wp_textdomain_registry, $pagenow, $wp_local_package;

	return WP_L10n_Functions::load_textdomain( $l10n, $l10n_unloaded, $wp_textdomain_registry, $pagenow, $_GET, $_COOKIE, $_REQUEST, $wp_local_package, $wp_local_package, $domain, $mofile, $locale );
}

/**
 * Unloads translations for a text domain.
 *
 * @since 3.0.0
 * @since 6.1.0 Added the `$reloadable` parameter.
 *
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n          An array of all currently loaded text domains.
 * @global array<string, true>                                 $l10n_unloaded An array of all text domains that have been unloaded again.
 *
 * @param string $domain     Text domain. Unique identifier for retrieving translated strings.
 * @param bool   $reloadable Whether the text domain can be loaded just-in-time again.
 * @return bool Whether textdomain was unloaded.
 */
function unload_textdomain( $domain, $reloadable = false ) {
	global $l10n, $l10n_unloaded;

	return WP_L10n_Functions::unload_textdomain( $l10n, $l10n_unloaded, $domain, $reloadable );
}

/**
 * Loads default translated strings based on locale.
 *
 * Loads the .mo file in WP_LANG_DIR constant path from WordPress root.
 * The translated (.mo) file is named based on the locale.
 *
 * @see load_textdomain()
 *
 * @since 1.5.0
 *
 * @param string $locale Optional. Locale to load. Default is the value of get_locale().
 * @return bool Whether the textdomain was loaded.
 */
function load_default_textdomain( $locale = null ) {
	return WP_L10n_Functions::load_default_textdomain( $locale );
}

/**
 * Loads a plugin's translated strings.
 *
 * If the path is not given then it will be the root of the plugin directory.
 *
 * The .mo file should be named based on the text domain with a dash, and then the locale exactly.
 *
 * @since 1.5.0
 * @since 4.6.0 The function now tries to load the .mo file from the languages directory first.
 * @since 6.7.0 Translations are no longer immediately loaded, but handed off to the just-in-time loading mechanism.
 *
 * @global WP_Textdomain_Registry                              $wp_textdomain_registry WordPress Textdomain Registry.
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n                   An array of all currently loaded text domains.
 *
 * @param string       $domain          Unique identifier for retrieving translated strings
 * @param string|false $deprecated      Optional. Deprecated. Use the $plugin_rel_path parameter instead.
 *                                      Default false.
 * @param string|false $plugin_rel_path Optional. Relative path to WP_PLUGIN_DIR where the .mo file resides.
 *                                      Default false.
 * @return bool True when textdomain is successfully loaded, false otherwise.
 *
 * @phpstan-param false $deprecated
 */
function load_plugin_textdomain( $domain, $deprecated = false, $plugin_rel_path = false ) {
	global $wp_textdomain_registry, $l10n;

	return WP_L10n_Functions::load_plugin_textdomain( $wp_textdomain_registry, $l10n, $domain, $deprecated, $plugin_rel_path );
}

/**
 * Loads the translated strings for a plugin residing in the mu-plugins directory.
 *
 * @since 3.0.0
 * @since 4.6.0 The function now tries to load the .mo file from the languages directory first.
 * @since 6.7.0 Translations are no longer immediately loaded, but handed off to the just-in-time loading mechanism.
 *
 * @global WP_Textdomain_Registry                              $wp_textdomain_registry WordPress Textdomain Registry.
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n                   An array of all currently loaded text domains.
 *
 * @param string $domain             Text domain. Unique identifier for retrieving translated strings.
 * @param string $mu_plugin_rel_path Optional. Relative to `WPMU_PLUGIN_DIR` directory in which the .mo
 *                                   file resides. Default empty string.
 * @return bool True when textdomain is successfully loaded, false otherwise.
 */
function load_muplugin_textdomain( $domain, $mu_plugin_rel_path = '' ) {
	global $wp_textdomain_registry, $l10n;

	return WP_L10n_Functions::load_muplugin_textdomain( $wp_textdomain_registry, $l10n, $domain, $mu_plugin_rel_path );
}

/**
 * Loads the theme's translated strings.
 *
 * If the current locale exists as a .mo file in the theme's root directory, it
 * will be included in the translated strings by the $domain.
 *
 * The .mo files must be named based on the locale exactly.
 *
 * @since 1.5.0
 * @since 4.6.0 The function now tries to load the .mo file from the languages directory first.
 * @since 6.7.0 Translations are no longer immediately loaded, but handed off to the just-in-time loading mechanism.
 *
 * @global WP_Textdomain_Registry                              $wp_textdomain_registry WordPress Textdomain Registry.
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n                   An array of all currently loaded text domains.
 *
 * @param string       $domain Text domain. Unique identifier for retrieving translated strings.
 * @param string|false $path   Optional. Path to the directory containing the .mo file.
 *                             Default false.
 * @return bool True when textdomain is successfully loaded, false otherwise.
 */
function load_theme_textdomain( $domain, $path = false ) {
	global $wp_textdomain_registry, $l10n;

	return WP_L10n_Functions::load_theme_textdomain( $wp_textdomain_registry, $l10n, $domain, $path );
}

/**
 * Loads the child theme's translated strings.
 *
 * If the current locale exists as a .mo file in the child theme's
 * root directory, it will be included in the translated strings by the $domain.
 *
 * The .mo files must be named based on the locale exactly.
 *
 * @since 2.9.0
 *
 * @param string       $domain Text domain. Unique identifier for retrieving translated strings.
 * @param string|false $path   Optional. Path to the directory containing the .mo file.
 *                             Default false.
 * @return bool True when the theme textdomain is successfully loaded, false otherwise.
 */
function load_child_theme_textdomain( $domain, $path = false ) {
	return WP_L10n_Functions::load_child_theme_textdomain( $domain, $path );
}

/**
 * Loads the script translated strings.
 *
 * @since 5.0.0
 * @since 5.0.2 Uses load_script_translations() to load translation data.
 * @since 5.1.0 The `$domain` parameter was made optional.
 *
 * @see WP_Scripts::set_translations()
 *
 * @param string $handle Name of the script to register a translation domain to.
 * @param string $domain Optional. Text domain. Default 'default'.
 * @param string $path   Optional. The full file path to the directory containing translation files.
 * @return string|false The translated strings in JSON encoding on success,
 *                      false if the script textdomain could not be loaded.
 */
function load_script_textdomain( $handle, $domain = 'default', $path = '' ) {
	return WP_L10n_Functions::load_script_textdomain( $handle, $domain, $path );
}

/**
 * Loads the translation data for a given script module ID and text domain.
 *
 * Works like {@see load_script_textdomain()} but for script modules registered
 * via {@see wp_register_script_module()}.
 *
 * @since 7.0.0
 *
 * @param string $id     The script module identifier.
 * @param string $domain Optional. Text domain. Default 'default'.
 * @param string $path   Optional. The full file path to the directory containing translation files.
 * @return string|false The JSON-encoded translated strings for the given script module and text domain.
 *                      False if there are none.
 */
function load_script_module_textdomain( string $id, string $domain = 'default', string $path = '' ) {
	return WP_L10n_Functions::load_script_module_textdomain( $id, $domain, $path );
}

/**
 * Resolves and loads the translation JSON file for a given script or script module source URL.
 *
 * This is a shared implementation used by {@see load_script_textdomain()} and
 * {@see load_script_module_textdomain()} to avoid duplicating the path
 * resolution and file lookup logic.
 *
 * @since 7.0.0
 * @access private
 *
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 *
 * @param string $handle    Name of the script or script module identifier to register a translation domain to.
 * @param string $src       Absolute source URL of the script or script module.
 * @param string $domain    Text domain.
 * @param string $path      The full file path to the directory containing translation files,
 *                          or an empty string to use the default path from the text domain registry.
 * @param bool   $is_module Whether the source belongs to a script module (true) or a classic script (false).
 * @return string|false The JSON-encoded translated strings on success, false otherwise.
 */
function _load_script_textdomain_from_src( string $handle, string $src, string $domain, string $path, bool $is_module ) {
	global $wp_textdomain_registry, $pagenow, $wp_local_package;

	return WP_L10n_Functions::_load_script_textdomain_from_src( $wp_textdomain_registry, $pagenow, $_GET, $_COOKIE, $_REQUEST, $wp_local_package, $wp_local_package, $handle, $src, $domain, $path, $is_module );
}

/**
 * Loads the translation data for the given script handle and text domain.
 *
 * @since 5.0.2
 *
 * @param string|false $file   Path to the translation file to load. False if there isn't one.
 * @param string       $handle Name of the script to register a translation domain to.
 * @param string       $domain The text domain.
 * @return string|false The JSON-encoded translated strings for the given script handle and text domain.
 *                      False if there are none.
 */
function load_script_translations( $file, $handle, $domain ) {
	return WP_L10n_Functions::load_script_translations( $file, $handle, $domain );
}

/**
 * Loads plugin and theme text domains just-in-time.
 *
 * When a textdomain is encountered for the first time, we try to load
 * the translation file from `wp-content/languages`, removing the need
 * to call load_plugin_textdomain() or load_theme_textdomain().
 *
 * @since 4.6.0
 * @access private
 *
 * @global array<string, true>    $l10n_unloaded          An array of all text domains that have been unloaded again.
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 *
 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
 * @return bool True when the textdomain is successfully loaded, false otherwise.
 */
function _load_textdomain_just_in_time( $domain ) {
	global $l10n_unloaded, $wp_textdomain_registry, $pagenow, $wp_local_package, $l10n;

	return WP_L10n_Functions::_load_textdomain_just_in_time( $l10n_unloaded, $wp_textdomain_registry, $pagenow, $_GET, $_COOKIE, $_REQUEST, $wp_local_package, $wp_local_package, $l10n, $domain );
}

/**
 * Returns the Translations instance for a text domain.
 *
 * If there isn't one, returns empty Translations instance.
 *
 * @since 2.8.0
 *
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n An array of all currently loaded text domains.
 *
 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
 * @return WP_Translations|Translations|NOOP_Translations A Translations instance.
 */
function get_translations_for_domain( $domain ) {
	global $l10n, $l10n_unloaded, $wp_textdomain_registry, $pagenow, $wp_local_package;

	return WP_L10n_Functions::get_translations_for_domain( $l10n, $l10n_unloaded, $wp_textdomain_registry, $pagenow, $_GET, $_COOKIE, $_REQUEST, $wp_local_package, $wp_local_package, $domain );
}

/**
 * Determines whether there are translations for the text domain.
 *
 * @since 3.0.0
 *
 * @global array<string, WP_Translations|NOOP_Translations|MO> $l10n An array of all currently loaded text domains.
 *
 * @param string $domain Text domain. Unique identifier for retrieving translated strings.
 * @return bool Whether there are translations.
 */
function is_textdomain_loaded( $domain ) {
	global $l10n;

	return WP_L10n_Functions::is_textdomain_loaded( $l10n, $domain );
}

/**
 * Translates role name.
 *
 * Since the role names are in the database and not in the source there
 * are dummy gettext calls to get them into the POT file and this function
 * properly translates them back.
 *
 * The before_last_bar() call is needed, because older installations keep the roles
 * using the old context format: 'Role name|User role' and just skipping the
 * content after the last bar is easier than fixing them in the DB. New installations
 * won't suffer from that problem.
 *
 * @since 2.8.0
 * @since 5.2.0 Added the `$domain` parameter.
 *
 * @param string $name   The role name.
 * @param string $domain Optional. Text domain. Unique identifier for retrieving translated strings.
 *                       Default 'default'.
 * @return string Translated role name on success, original name on failure.
 */
function translate_user_role( $name, $domain = 'default' ) {
	return WP_L10n_Functions::translate_user_role( $name, $domain );
}

/**
 * Gets all available languages based on the presence of *.mo and *.l10n.php files in a given directory.
 *
 * The default directory is WP_LANG_DIR.
 *
 * @since 3.0.0
 * @since 4.7.0 The results are now filterable with the {@see 'get_available_languages'} filter.
 * @since 6.5.0 The initial file list is now cached and also takes into account *.l10n.php files.
 *
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 *
 * @param string $dir A directory to search for language files.
 *                    Default WP_LANG_DIR.
 * @return string[] An array of language codes or an empty array if no languages are present.
 *                  Language codes are formed by stripping the file extension from the language file names.
 */
function get_available_languages( $dir = null ) {
	global $wp_textdomain_registry;

	return WP_L10n_Functions::get_available_languages( $wp_textdomain_registry, $dir );
}

/**
 * Gets installed translations.
 *
 * Looks in the wp-content/languages directory for translations of
 * plugins or themes.
 *
 * @since 3.7.0
 *
 * @global WP_Textdomain_Registry $wp_textdomain_registry WordPress Textdomain Registry.
 *
 * @param string $type What to search for. Accepts 'plugins', 'themes', 'core'.
 * @return array<string, array<string, array<string, string>>> Array of language data, keyed by text domain
 *                                                             and then by locale, each value being the
 *                                                             translation file headers.
 *
 * @phpstan-return (
 *     $type is 'plugins'|'themes'|'core'
 *         ? array<string, array<string, array{
 *             'POT-Creation-Date': string,
 *             'PO-Revision-Date': string,
 *             'Project-Id-Version': string,
 *             'X-Generator': string,
 *         }>>
 *         : array{}
 * )
 */
function wp_get_installed_translations( $type ) {
	global $wp_textdomain_registry;

	return WP_L10n_Functions::wp_get_installed_translations( $wp_textdomain_registry, $type );
}

/**
 * Extracts headers from a PO file.
 *
 * @since 3.7.0
 *
 * @param string $po_file Path to PO file.
 * @return array<string, string> Array of PO file header values keyed by header name.
 *
 * @phpstan-return array{
 *     'POT-Creation-Date': string,
 *     'PO-Revision-Date': string,
 *     'Project-Id-Version': string,
 *     'X-Generator': string,
 * }
 */
function wp_get_pomo_file_data( $po_file ) {
	return WP_L10n_Functions::wp_get_pomo_file_data( $po_file );
}

/**
 * Extracts headers from a PHP translation file.
 *
 * @since 6.6.0
 *
 * @param string $php_file Path to a `.l10n.php` file.
 * @return array<string, string> Array of file header values keyed by header name.
 *
 * @phpstan-return array{
 *     'POT-Creation-Date': string,
 *     'PO-Revision-Date': string,
 *     'Project-Id-Version': string,
 *     'X-Generator': string,
 * }
 */
function wp_get_l10n_php_file_data( $php_file ) {
	return WP_L10n_Functions::wp_get_l10n_php_file_data( $php_file );
}

/**
 * Displays or returns a Language selector.
 *
 * @since 4.0.0
 * @since 4.3.0 Introduced the `echo` argument.
 * @since 4.7.0 Introduced the `show_option_site_default` argument.
 * @since 5.1.0 Introduced the `show_option_en_us` argument.
 * @since 5.9.0 Introduced the `explicit_option_en_us` argument.
 *
 * @see get_available_languages()
 * @see wp_get_available_translations()
 *
 * @param string|array $args {
 *     Optional. Array or string of arguments for outputting the language selector.
 *
 *     @type string   $id                           ID attribute of the select element. Default 'locale'.
 *     @type string   $name                         Name attribute of the select element. Default 'locale'.
 *     @type string[] $languages                    List of installed languages, contain only the locales.
 *                                                  Default empty array.
 *     @type array    $translations                 List of available translations. Default result of
 *                                                  wp_get_available_translations().
 *     @type string   $selected                     Language which should be selected. Default empty.
 *     @type bool|int $echo                         Whether to echo the generated markup. Accepts 0, 1, or their
 *                                                  boolean equivalents. Default 1.
 *     @type bool     $show_available_translations  Whether to show available translations. Default true.
 *     @type bool     $show_option_site_default     Whether to show an option to fall back to the site's locale. Default false.
 *     @type bool     $show_option_en_us            Whether to show an option for English (United States). Default true.
 *     @type bool     $explicit_option_en_us        Whether the English (United States) option uses an explicit value of en_US
 *                                                  instead of an empty value. Default false.
 * }
 * @return string|void HTML dropdown list of languages. Always returned, whether or not
 *                     'echo' is true; nothing is returned when the 'id' or 'name'
 *                     argument is empty.
 * @phpstan-return (
 *     $args is array{ id: ''|'0', ... }
 *         ? void
 *         : ( $args is array{ name: ''|'0', ... }
 *             ? void
 *             : ( $args is array ? string : string|void ) )
 * )
 */
function wp_dropdown_languages( $args = array() ) {
	return WP_L10n_Functions::wp_dropdown_languages( $args );
}

/**
 * Determines whether the current locale is right-to-left (RTL).
 *
 * For more information on this and similar theme functions, check out
 * the {@link https://developer.wordpress.org/themes/basics/conditional-tags/
 * Conditional Tags} article in the Theme Developer Handbook.
 *
 * @since 3.0.0
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 *
 * @return bool Whether locale is RTL.
 */
function is_rtl() {
	global $wp_locale;

	return WP_L10n_Functions::is_rtl( $wp_locale );
}

/**
 * Switches the translations according to the given locale.
 *
 * @since 4.7.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 *
 * @param string $locale The locale.
 * @return bool True on success, false on failure.
 */
function switch_to_locale( $locale ) {
	global $wp_locale_switcher;

	return WP_L10n_Functions::switch_to_locale( $wp_locale_switcher, $locale );
}

/**
 * Switches the translations according to the given user's locale.
 *
 * @since 6.2.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 *
 * @param int $user_id User ID.
 * @return bool True on success, false on failure.
 */
function switch_to_user_locale( $user_id ) {
	global $wp_locale_switcher;

	return WP_L10n_Functions::switch_to_user_locale( $wp_locale_switcher, $user_id );
}

/**
 * Restores the translations according to the previous locale.
 *
 * @since 4.7.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 *
 * @return string|false Locale on success, false on error.
 */
function restore_previous_locale() {
	global $wp_locale_switcher;

	return WP_L10n_Functions::restore_previous_locale( $wp_locale_switcher );
}

/**
 * Restores the translations according to the original locale.
 *
 * @since 4.7.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 *
 * @return string|false Locale on success, false on error.
 */
function restore_current_locale() {
	global $wp_locale_switcher;

	return WP_L10n_Functions::restore_current_locale( $wp_locale_switcher );
}

/**
 * Determines whether switch_to_locale() is in effect.
 *
 * @since 4.7.0
 *
 * @global WP_Locale_Switcher $wp_locale_switcher WordPress locale switcher object.
 *
 * @return bool True if the locale has been switched, false otherwise.
 */
function is_locale_switched() {
	global $wp_locale_switcher;

	return WP_L10n_Functions::is_locale_switched( $wp_locale_switcher );
}

/**
 * Translates the provided settings value using its i18n schema.
 *
 * @since 5.9.0
 * @access private
 *
 * @param string|string[]|array[]|object $i18n_schema I18n schema for the setting.
 * @param string|string[]|array[]        $settings    Value for the settings.
 * @param string                         $textdomain  Textdomain to use with translations.
 * @return string|string[]|array[] Translated settings.
 */
function translate_settings_using_i18n_schema( $i18n_schema, $settings, $textdomain ) {
	return WP_L10n_Functions::translate_settings_using_i18n_schema( $i18n_schema, $settings, $textdomain );
}

/**
 * Retrieves the list item separator based on the locale.
 *
 * @since 6.0.0
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 *
 * @return string Locale-specific list item separator.
 */
function wp_get_list_item_separator() {
	global $wp_locale;

	return WP_L10n_Functions::wp_get_list_item_separator( $wp_locale );
}

/**
 * Retrieves the word count type based on the locale.
 *
 * @since 6.2.0
 *
 * @global WP_Locale $wp_locale WordPress date and time locale object.
 *
 * @return string Locale-specific word count type. Possible values are `characters_excluding_spaces`,
 *                `characters_including_spaces`, or `words`. Defaults to `words`.
 *
 * @phpstan-return 'characters_excluding_spaces'|'characters_including_spaces'|'words'
 */
function wp_get_word_count_type() {
	global $wp_locale;

	return WP_L10n_Functions::wp_get_word_count_type( $wp_locale );
}

/**
 * Returns a boolean to indicate whether a translation exists for a given string with optional text domain and locale.
 *
 * @since 6.7.0
 *
 * @param string  $singular   Singular translation to check.
 * @param string  $textdomain Optional. Text domain. Default 'default'.
 * @param ?string $locale     Optional. Locale. Default current locale.
 * @return bool  True if the translation exists, false otherwise.
 */
function has_translation( string $singular, string $textdomain = 'default', ?string $locale = null ): bool {
	return WP_L10n_Functions::has_translation( $singular, $textdomain, $locale );
}
