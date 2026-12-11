<?php
/**
 * Implements functions declared in options-connectors.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Options_Connectors_Functions {
	/** @see _wp_connectors_preload_paths() */
	public static function _wp_connectors_preload_paths( array $preload_paths ): array {
		// getEntityRecord( 'root', 'site' ) in use-connector-plugin.ts / ai-plugin-callout.tsx.
		$preload_paths[] = '/wp/v2/settings';

		// canUser( 'create', { kind: 'root', name: 'plugin' } ) in stage.tsx.
		$preload_paths[] = array( '/wp/v2/plugins', 'OPTIONS' );

		// AiPluginCallout in routes/connectors-home/ai-plugin-callout.tsx queries this
		// hardcoded ID to check whether the WP AI plugin is installed/active.
		$preload_paths[] = '/wp/v2/plugins/ai/ai?context=edit';

		// getEntityRecord( 'root', 'plugin', <basename> ) per connector in use-connector-plugin.ts.
		foreach ( WP_Connectors_Functions::wp_get_connectors() as $connector_data ) {
			if ( empty( $connector_data['plugin']['file'] ) ) {
				continue;
			}
			// core-data's plugin entity uses the basename with `.php` stripped
			// as the record key (see routes/connectors-home/use-connector-plugin.ts).
			$basename        = preg_replace( '/\.php$/', '', WP_Plugin_Functions::plugin_basename( $connector_data['plugin']['file'] ) );
			$preload_paths[] = '/wp/v2/plugins/' . $basename . '?context=edit';
		}

		return $preload_paths;
	}
}
