<?php
/**
 * Implements functions declared in connectors.php.
 *
 * @package WordPress
 */

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication;

class WP_Connectors_Functions {
	/** @see wp_is_connector_registered() */
	public static function wp_is_connector_registered( string $id ): bool {
		$registry = WP_Connector_Registry::get_instance();
		if ( null === $registry ) {
			return false;
		}

		return $registry->is_registered( $id );
	}

	/** @see wp_get_connector() */
	public static function wp_get_connector( string $id ): ?array {
		$registry = WP_Connector_Registry::get_instance();
		if ( null === $registry ) {
			return null;
		}

		return $registry->get_registered( $id );
	}

	/** @see wp_get_connectors() */
	public static function wp_get_connectors(): array {
		$registry = WP_Connector_Registry::get_instance();
		if ( null === $registry ) {
			return array();
		}

		return $registry->get_all_registered();
	}

	/** @see _wp_connectors_resolve_ai_provider_logo_url() */
	public static function _wp_connectors_resolve_ai_provider_logo_url( string $path ): ?string {
		if ( ! $path ) {
			return null;
		}

		$path = wp_normalize_path( $path );

		if ( ! file_exists( $path ) ) {
			return null;
		}

		$mu_plugin_dir = wp_normalize_path( WPMU_PLUGIN_DIR );
		if ( str_starts_with( $path, $mu_plugin_dir . '/' ) ) {
			$logo_url = WP_Link_Template_Functions::plugins_url( substr( $path, strlen( $mu_plugin_dir ) ), WPMU_PLUGIN_DIR . '/.' );
			return $logo_url ? $logo_url : null;
		}

		$plugin_dir = wp_normalize_path( WP_PLUGIN_DIR );
		if ( str_starts_with( $path, $plugin_dir . '/' ) ) {
			$logo_url = WP_Link_Template_Functions::plugins_url( substr( $path, strlen( $plugin_dir ) ) );
			return $logo_url ? $logo_url : null;
		}

		WP_Functions_Functions::_doing_it_wrong(
			'_wp_connectors_resolve_ai_provider_logo_url',
			__( 'Provider logo path must be located within the plugins or must-use plugins directory.' ),
			'7.0.0'
		);

		return null;
	}

	/** @see _wp_connectors_init() */
	public static function _wp_connectors_init(): void {
		$registry = new WP_Connector_Registry();
		WP_Connector_Registry::set_instance( $registry );

		// Only register default AI providers if AI support is enabled.
		if ( WP_Ai_Client_Functions::wp_supports_ai() ) {
			WP_Connectors_Functions::_wp_connectors_register_default_ai_providers( $registry );
		}

		// Non-AI default connectors.
		$registry->register(
			'akismet',
			array(
				'name'           => __( 'Akismet Anti-spam' ),
				'description'    => __( 'Protect your site from spam.' ),
				'type'           => 'spam_filtering',
				'plugin'         => array(
					'file'      => 'akismet/akismet.php',
					'is_active' => static function () {
						return defined( 'AKISMET_VERSION' );
					},
				),
				'authentication' => array(
					'method'          => 'api_key',
					'credentials_url' => 'https://akismet.com/get/',
					'setting_name'    => 'wordpress_api_key',
					'constant_name'   => 'WPCOM_API_KEY',
				),
			)
		);

		/**
		 * Fires when the connector registry is ready for plugins to register connectors.
		 *
		 * Built-in connectors and any AI providers auto-discovered from the WP AI Client
		 * registry have already been registered at this point and cannot be unhooked.
		 *
		 * AI provider plugins that register with the WP AI Client do not need to use
		 * this action — their connectors are created automatically. This action is
		 * primarily for registering non-AI-provider connectors or overriding metadata
		 * on existing connectors.
		 *
		 * Use `$registry->register()` within this action to add new connectors.
		 * To override an existing connector, unregister it first, then re-register
		 * with updated data.
		 *
		 * Example — overriding metadata on an auto-discovered connector:
		 *
		 *     add_action( 'wp_connectors_init', function ( WP_Connector_Registry $registry ) {
		 *         if ( $registry->is_registered( 'anthropic' ) ) {
		 *             $connector = $registry->unregister( 'anthropic' );
		 *             $connector['description'] = __( 'Custom description for Anthropic.', 'my-plugin' );
		 *             $registry->register( 'anthropic', $connector );
		 *         }
		 *     } );
		 *
		 * @since 7.0.0
		 *
		 * @param WP_Connector_Registry $registry Connector registry instance.
		 */
		do_action( 'wp_connectors_init', $registry );
	}

	/** @see _wp_connectors_register_default_ai_providers() */
	public static function _wp_connectors_register_default_ai_providers( WP_Connector_Registry $registry ): void {
		// Built-in connectors.
		$defaults = array(
			'anthropic' => array(
				'name'           => 'Anthropic',
				'description'    => __( 'Text generation with Claude.' ),
				'type'           => 'ai_provider',
				'plugin'         => array(
					'file' => 'ai-provider-for-anthropic/plugin.php',
				),
				'authentication' => array(
					'method'          => 'api_key',
					'credentials_url' => 'https://platform.claude.com/settings/keys',
				),
			),
			'google'    => array(
				'name'           => 'Google',
				'description'    => __( 'Text and image generation with Gemini and Imagen.' ),
				'type'           => 'ai_provider',
				'plugin'         => array(
					'file' => 'ai-provider-for-google/plugin.php',
				),
				'authentication' => array(
					'method'          => 'api_key',
					'credentials_url' => 'https://aistudio.google.com/api-keys',
				),
			),
			'openai'    => array(
				'name'           => 'OpenAI',
				'description'    => __( 'Text and image generation with GPT and Dall-E.' ),
				'type'           => 'ai_provider',
				'plugin'         => array(
					'file' => 'ai-provider-for-openai/plugin.php',
				),
				'authentication' => array(
					'method'          => 'api_key',
					'credentials_url' => 'https://platform.openai.com/api-keys',
				),
			),
		);

		// Merge AI Client registry data on top of defaults.
		// Registry values (from provider plugins) take precedence over hardcoded fallbacks.
		$ai_registry = AiClient::defaultRegistry();

		foreach ( array_filter( $ai_registry->getRegisteredProviderIds() ) as $connector_id ) {
			$provider_class_name = $ai_registry->getProviderClassName( $connector_id );
			$provider_metadata   = $provider_class_name::metadata();

			$auth_method = $provider_metadata->getAuthenticationMethod();
			$is_api_key  = null !== $auth_method && $auth_method->isApiKey();

			if ( $is_api_key ) {
				$credentials_url = $provider_metadata->getCredentialsUrl();
				$authentication  = array(
					'method' => 'api_key',
				);
				if ( $credentials_url ) {
					$authentication['credentials_url'] = $credentials_url;
				}
			} else {
				$authentication = array( 'method' => 'none' );
			}

			$name        = $provider_metadata->getName();
			$description = $provider_metadata->getDescription();
			$logo_url    = $provider_metadata->getLogoPath()
				? WP_Connectors_Functions::_wp_connectors_resolve_ai_provider_logo_url( $provider_metadata->getLogoPath() )
				: null;

			if ( isset( $defaults[ $connector_id ] ) ) {
				// Override fields with non-empty registry values.
				if ( $name ) {
					$defaults[ $connector_id ]['name'] = $name;
				}
				if ( $description ) {
					$defaults[ $connector_id ]['description'] = $description;
				}
				if ( $logo_url ) {
					$defaults[ $connector_id ]['logo_url'] = $logo_url;
				}
				// Always update auth method; keep existing credentials_url as fallback.
				$defaults[ $connector_id ]['authentication']['method'] = $authentication['method'];
				if ( ! empty( $authentication['credentials_url'] ) ) {
					$defaults[ $connector_id ]['authentication']['credentials_url'] = $authentication['credentials_url'];
				}
			} else {
				$defaults[ $connector_id ] = array(
					'name'           => $name ? $name : ucwords( $connector_id ),
					'description'    => $description ? $description : '',
					'type'           => 'ai_provider',
					'authentication' => $authentication,
				);
				if ( $logo_url ) {
					$defaults[ $connector_id ]['logo_url'] = $logo_url;
				}
			}
		}

		// Register all default connectors directly on the registry.
		/** @var lowercase-string&non-empty-string $id AI Client provider IDs are validated as lowercase by ProviderMetadata. */
		foreach ( $defaults as $id => $args ) {
			if ( 'api_key' === $args['authentication']['method'] ) {
				$sanitized_id = str_replace( '-', '_', $id );

				$args['authentication']['setting_name'] = "connectors_ai_{$sanitized_id}_api_key";

				// All AI providers use the {CONSTANT_CASE_ID}_API_KEY naming convention.
				$constant_case_key = strtoupper( (string) preg_replace( '/([a-z])([A-Z])/', '$1_$2', $sanitized_id ) ) . '_API_KEY';

				$args['authentication']['constant_name'] = $constant_case_key;
				$args['authentication']['env_var_name']  = $constant_case_key;
			}

			$args['plugin']['is_active'] = static function () use ( $ai_registry, $id ): bool {
				try {
					return $ai_registry->hasProvider( $id );
				} catch ( Exception $e ) {
					return false;
				}
			};

			$registry->register( $id, $args );
		}
	}

	/** @see _wp_connectors_mask_api_key() */
	public static function _wp_connectors_mask_api_key( string $key ): string {
		if ( strlen( $key ) <= 4 ) {
			return $key;
		}

		return str_repeat( "\u{2022}", min( strlen( $key ) - 4, 16 ) ) . substr( $key, -4 );
	}

	/** @see _wp_connectors_get_api_key_source() */
	public static function _wp_connectors_get_api_key_source( string $setting_name, string $env_var_name = '', string $constant_name = '' ): string {
		// Check environment variable first.
		if ( '' !== $env_var_name ) {
			$env_value = getenv( $env_var_name );
			if ( false !== $env_value && '' !== $env_value ) {
				return 'env';
			}
		}

		// Check PHP constant.
		if ( '' !== $constant_name && defined( $constant_name ) ) {
			$const_value = constant( $constant_name );
			if ( is_string( $const_value ) && '' !== $const_value ) {
				return 'constant';
			}
		}

		// Check database.
		$db_value = WP_Option_Functions::get_option( $setting_name, '' );
		if ( '' !== $db_value ) {
			return 'database';
		}

		return 'none';
	}

	/** @see wp_connectors_parse_application_password_credentials() */
	public static function wp_connectors_parse_application_password_credentials( string $value ): array {
		$separator = strpos( $value, ':' );
		// Trim so surrounding whitespace or a trailing newline (common when the
		// value comes from a file or `.env`) does not become part of the credentials.
		$username = false === $separator ? '' : trim( substr( $value, 0, $separator ) );
		$password = false === $separator ? '' : trim( substr( $value, $separator + 1 ) );

		if ( '' === $username || '' === $password ) {
			return array(
				'username' => '',
				'password' => '',
			);
		}

		return array(
			'username' => $username,
			'password' => $password,
		);
	}

	/** @see wp_connectors_get_application_password_credentials() */
	public static function wp_connectors_get_application_password_credentials( array $auth ): array {
		// Check environment variable first.
		$env_var_name = $auth['env_var_name'] ?? '';
		if ( '' !== $env_var_name ) {
			$env_value = getenv( $env_var_name );
			if ( false !== $env_value && '' !== $env_value ) {
				$credentials = WP_Connectors_Functions::wp_connectors_parse_application_password_credentials( $env_value );
				if ( '' !== $credentials['username'] && '' !== $credentials['password'] ) {
					$credentials['source'] = 'env';
					return $credentials;
				}

				WP_Functions_Functions::_doing_it_wrong(
					'wp_connectors_get_application_password_credentials',
					sprintf(
						/* translators: %s: Environment variable name. */
						__( 'The %s environment variable must contain application password credentials in "username:password" format.' ),
						WP_Formatting_Functions::esc_html( $env_var_name )
					),
					'7.1.0'
				);
			}
		}

		// Check PHP constant.
		$constant_name = $auth['constant_name'] ?? '';
		if ( '' !== $constant_name && defined( $constant_name ) ) {
			$const_value = constant( $constant_name );
			if ( is_string( $const_value ) && '' !== $const_value ) {
				$credentials = WP_Connectors_Functions::wp_connectors_parse_application_password_credentials( $const_value );
				if ( '' !== $credentials['username'] && '' !== $credentials['password'] ) {
					$credentials['source'] = 'constant';
					return $credentials;
				}

				WP_Functions_Functions::_doing_it_wrong(
					'wp_connectors_get_application_password_credentials',
					sprintf(
						/* translators: %s: PHP constant name. */
						__( 'The %s constant must contain application password credentials in "username:password" format.' ),
						WP_Formatting_Functions::esc_html( $constant_name )
					),
					'7.1.0'
				);
			}
		}

		// Check database.
		$stored   = WP_Option_Functions::get_option( $auth['setting_name'] ?? '', array() );
		$username = is_array( $stored ) && isset( $stored['username'] ) && is_string( $stored['username'] ) ? $stored['username'] : '';
		$password = is_array( $stored ) && isset( $stored['password'] ) && is_string( $stored['password'] ) ? $stored['password'] : '';

		return array(
			'username' => $username,
			'password' => $password,
			'source'   => '' !== $username && '' !== $password ? 'database' : 'none',
		);
	}

	/** @see _wp_connectors_is_ai_api_key_valid() */
	public static function _wp_connectors_is_ai_api_key_valid( string $key, string $provider_id ): ?bool {
		try {
			$registry = AiClient::defaultRegistry();

			if ( ! $registry->hasProvider( $provider_id ) ) {
				WP_Functions_Functions::_doing_it_wrong(
					'_wp_connectors_is_ai_api_key_valid',
					sprintf(
						/* translators: %s: AI provider ID. */
						__( 'The provider "%s" is not registered in the AI client registry.' ),
						$provider_id
					),
					'7.0.0'
				);
				return null;
			}

			$registry->setProviderRequestAuthentication(
				$provider_id,
				new ApiKeyRequestAuthentication( $key )
			);

			return $registry->isProviderConfigured( $provider_id );
		} catch ( Exception $e ) {
			WP_Functions_Functions::wp_trigger_error( '_wp_connectors_is_ai_api_key_valid', $e->getMessage() );
			return null;
		}
	}

	/** @see wp_connectors_sanitize_application_password_credentials() */
	public static function wp_connectors_sanitize_application_password_credentials( $value, string $option = '' ): array {
		if ( ! is_array( $value ) ) {
			$value = array();
		}

		if ( '' === $option ) {
			$option = str_replace( 'sanitize_option_', '', (string) WP_Plugin_Functions::current_filter() );
		}

		$stored = WP_Option_Functions::get_option( $option );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$credentials = array();
		foreach ( array( 'username', 'password' ) as $field ) {
			if ( isset( $value[ $field ] ) && is_string( $value[ $field ] ) ) {
				$credentials[ $field ] = WP_Formatting_Functions::sanitize_text_field( $value[ $field ] );
			} else {
				$credentials[ $field ] = isset( $stored[ $field ] ) && is_string( $stored[ $field ] ) ? $stored[ $field ] : '';
			}
		}

		// A masked password means a client resubmitted a masked REST response.
		if ( str_repeat( "\u{2022}", 16 ) === $credentials['password'] ) {
			$credentials['password'] = isset( $stored['password'] ) && is_string( $stored['password'] ) ? $stored['password'] : '';
		}

		if ( '' === $credentials['username'] ) {
			return array(
				'username' => '',
				'password' => '',
			);
		}

		return $credentials;
	}

	/** @see _wp_connectors_rest_settings_dispatch() */
	public static function _wp_connectors_rest_settings_dispatch( WP_REST_Response $response, WP_REST_Server $server, WP_REST_Request $request ): WP_REST_Response {
		// Match the route the way WP_REST_Server::match_request_to_handler() does, ignoring case.
		if ( ! preg_match( '@^/wp/v2/settings$@i', $request->get_route() ) ) {
			return $response;
		}

		$data = $response->get_data();
		if ( ! is_array( $data ) ) {
			return $response;
		}

		$is_update = 'POST' === $request->get_method() || 'PUT' === $request->get_method();

		foreach ( WP_Connectors_Functions::wp_get_connectors() as $connector_id => $connector_data ) {
			$auth = $connector_data['authentication'];

			if ( 'application_password' === $auth['method'] && ! empty( $auth['setting_name'] ) ) {
				$setting_name = $auth['setting_name'];
				if ( array_key_exists( $setting_name, $data ) && is_array( $data[ $setting_name ] ) ) {
					$password = $data[ $setting_name ]['password'] ?? '';
					if ( is_string( $password ) && '' !== $password ) {
						$data[ $setting_name ]['password'] = str_repeat( "\u{2022}", 16 );
					}
				}
				continue;
			}

			if ( 'api_key' !== $auth['method'] || empty( $auth['setting_name'] ) ) {
				continue;
			}

			$setting_name = $auth['setting_name'];
			if ( ! array_key_exists( $setting_name, $data ) ) {
				continue;
			}

			$value = $data[ $setting_name ];

			// On update, validate AI provider keys submitted in the request before masking.
			// Non-AI connectors accept keys as-is; the service plugin handles its own validation.
			if ( $is_update
				&& $request->has_param( $setting_name )
				&& is_string( $value ) && '' !== $value
				&& 'ai_provider' === $connector_data['type']
			) {
				if ( true !== WP_Connectors_Functions::_wp_connectors_is_ai_api_key_valid( $value, $connector_id ) ) {
					WP_Option_Functions::update_option( $setting_name, '' );
					$data[ $setting_name ] = '';
					continue;
				}
			}

			// Mask the key in the response.
			if ( is_string( $value ) && '' !== $value ) {
				$data[ $setting_name ] = WP_Connectors_Functions::_wp_connectors_mask_api_key( $value );
			}
		}

		$response->set_data( $data );
		return $response;
	}

	/** @see _wp_register_default_connector_settings() */
	public static function _wp_register_default_connector_settings(): void {
		$registered_settings = WP_Option_Functions::get_registered_settings();

		foreach ( WP_Connectors_Functions::wp_get_connectors() as $connector_data ) {
			$auth = $connector_data['authentication'];
			if ( 'api_key' !== $auth['method'] && 'application_password' !== $auth['method'] ) {
				continue;
			}

			if ( empty( $auth['setting_name'] ) || isset( $registered_settings[ $auth['setting_name'] ] ) ) {
				continue;
			}
			$setting_name = $auth['setting_name'];

			if ( ! isset( $connector_data['plugin']['is_active'] ) || ! is_callable( $connector_data['plugin']['is_active'] ) ) {
				continue;
			}

			if ( ! call_user_func( $connector_data['plugin']['is_active'] ) ) {
				continue;
			}

			if ( 'api_key' === $auth['method'] ) {
				WP_Option_Functions::register_setting(
					'connectors',
					$setting_name,
					array(
						'type'              => 'string',
						'label'             => sprintf(
							/* translators: %s: Connector name. */
							__( '%s API Key' ),
							$connector_data['name']
						),
						'description'       => sprintf(
							/* translators: %s: Connector name. */
							__( 'API key for the %s connector.' ),
							$connector_data['name']
						),
						'default'           => '',
						'show_in_rest'      => true,
						'sanitize_callback' => 'sanitize_text_field',
					)
				);
			} elseif ( 'application_password' === $auth['method'] ) {
				WP_Option_Functions::register_setting(
					'connectors',
					$setting_name,
					array(
						'type'              => 'object',
						'label'             => sprintf(
							/* translators: %s: Connector name. */
							__( '%s Credentials' ),
							$connector_data['name']
						),
						'description'       => sprintf(
							/* translators: %s: Connector name. */
							__( 'Application password credentials for the %s connector.' ),
							$connector_data['name']
						),
						'default'           => array(
							'username' => '',
							'password' => '',
						),
						'show_in_rest'      => array(
							'schema' => array(
								'type'                 => 'object',
								'properties'           => array(
									'username' => array(
										'type' => 'string',
									),
									'password' => array(
										'type' => 'string',
									),
								),
								'additionalProperties' => false,
							),
						),
						'sanitize_callback' => static function ( $value ) use ( $setting_name ) {
							return WP_Connectors_Functions::wp_connectors_sanitize_application_password_credentials( $value, $setting_name );
						},
					)
				);
			}
		}
	}

	/** @see _wp_connectors_pass_default_keys_to_ai_client() */
	public static function _wp_connectors_pass_default_keys_to_ai_client(): void {
		try {
			$ai_registry = AiClient::defaultRegistry();
			foreach ( WP_Connectors_Functions::wp_get_connectors() as $connector_id => $connector_data ) {
				if ( 'ai_provider' !== $connector_data['type'] ) {
					continue;
				}

				$auth = $connector_data['authentication'];
				if ( 'api_key' !== $auth['method'] || empty( $auth['setting_name'] ) ) {
					continue;
				}

				if ( ! $ai_registry->hasProvider( $connector_id ) ) {
					continue;
				}

				// Skip if the key is already provided via env var or constant.
				$key_source = WP_Connectors_Functions::_wp_connectors_get_api_key_source( $auth['setting_name'], $auth['env_var_name'] ?? '', $auth['constant_name'] ?? '' );
				if ( 'env' === $key_source || 'constant' === $key_source ) {
					continue;
				}

				$api_key = WP_Option_Functions::get_option( $auth['setting_name'], '' );
				if ( ! is_string( $api_key ) || '' === $api_key ) {
					continue;
				}

				$ai_registry->setProviderRequestAuthentication(
					$connector_id,
					new ApiKeyRequestAuthentication( $api_key )
				);
			}
		} catch ( Exception $e ) {
			WP_Functions_Functions::wp_trigger_error( '_wp_connectors_pass_default_keys_to_ai_client', $e->getMessage() );
		}
	}

	/** @see _wp_connectors_get_connector_script_module_data() */
	public static function _wp_connectors_get_connector_script_module_data( array $data ): array {
		$registry = AiClient::defaultRegistry();

		if ( ! function_exists( 'validate_plugin' ) ) {
			WP_Admin_Plugin_Functions::register_legacy_functions();
		}

		$connectors = array();
		foreach ( WP_Connectors_Functions::wp_get_connectors() as $connector_id => $connector_data ) {
			$auth     = $connector_data['authentication'];
			$auth_out = array( 'method' => $auth['method'] );

			if ( 'api_key' === $auth['method'] ) {
				$auth_out['settingName']    = $auth['setting_name'] ?? '';
				$auth_out['credentialsUrl'] = $auth['credentials_url'] ?? null;
				$key_source                 = WP_Connectors_Functions::_wp_connectors_get_api_key_source( $auth['setting_name'] ?? '', $auth['env_var_name'] ?? '', $auth['constant_name'] ?? '' );
				$auth_out['keySource']      = $key_source;

				if ( 'ai_provider' === $connector_data['type'] ) {
					try {
						$auth_out['isConnected'] = $registry->hasProvider( $connector_id ) && $registry->isProviderConfigured( $connector_id );
					} catch ( Exception $e ) {
						$auth_out['isConnected'] = false;
					}
				} else {
					$auth_out['isConnected'] = 'none' !== $key_source;
				}
			} elseif ( 'application_password' === $auth['method'] ) {
				$credentials = WP_Connectors_Functions::wp_connectors_get_application_password_credentials( $auth );

				$auth_out['settingName']    = $auth['setting_name'] ?? '';
				$auth_out['credentialsUrl'] = $auth['credentials_url'] ?? null;
				$auth_out['keySource']      = $credentials['source'];
				$auth_out['isConnected']    = '' !== $credentials['username'] && '' !== $credentials['password'];
			}

			$connector_out = array(
				'name'           => $connector_data['name'],
				'description'    => $connector_data['description'],
				'logoUrl'        => ! empty( $connector_data['logo_url'] ) ? $connector_data['logo_url'] : null,
				'type'           => $connector_data['type'],
				'authentication' => $auth_out,
			);

			if ( ! empty( $connector_data['plugin']['file'] ) ) {
				$file         = $connector_data['plugin']['file'];
				$is_activated = (bool) call_user_func( $connector_data['plugin']['is_active'] );
				$is_installed = $is_activated || 0 === WP_Admin_Plugin_Functions::validate_plugin( $file );

				$connector_out['plugin'] = array(
					'file'        => $file,
					'isInstalled' => $is_installed,
					'isActivated' => $is_activated,
				);
			}

			$connectors[ $connector_id ] = $connector_out;
		}
		ksort( $connectors );
		$data['connectors']        = $connectors;
		$data['isFileModDisabled'] = ! WP_Load_Functions::wp_is_file_mod_allowed( 'install_plugins' );
		return $data;
	}
}
