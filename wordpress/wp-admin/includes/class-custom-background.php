<?php
/**
 * The custom background script.
 *
 * @package WordPress
 * @subpackage Administration
 */

/**
 * The custom background class.
 *
 * @since 3.0.0
 */
#[AllowDynamicProperties]
class Custom_Background {

	/** @var WP_Request_Environment|null Request data used by the service. */
	private $request_environment;

	private function get_request_environment(): WP_Request_Environment {
		return $this->request_environment ??= _wp_request_environment();
	}

	/**
	 * Callback for administration header.
	 *
	 * @since 3.0.0
	 * @var callable|string|null
	 *
	 * @phpstan-var ''|(callable(): mixed)|null
	 */
	public $admin_header_callback;

	/**
	 * Callback for header div.
	 *
	 * @since 3.0.0
	 * @var callable|string|null
	 *
	 * @phpstan-var ''|(callable(): mixed)|null
	 */
	public $admin_image_div_callback;

	/**
	 * Used to trigger a success message when settings updated and set to true.
	 *
	 * @since 3.0.0
	 * @var bool
	 */
	private $updated;

	/**
	 * Constructor - Registers administration header callback.
	 *
	 * @since 3.0.0
	 *
	 * @param callable|string|null $admin_header_callback    Optional. Administration header callback.
	 *                                                       Empty string or null for none. Default empty string.
	 * @param callable|string|null $admin_image_div_callback Optional. Custom image div output callback.
	 *                                                       Empty string or null for none. Default empty string.
	 *
	 * @phpstan-param ''|(callable(): mixed)|null $admin_header_callback
	 * @phpstan-param ''|(callable(): mixed)|null $admin_image_div_callback
	 * @param WP_Request_Environment|null $request_environment Optional. The request data to use.
	 */
	public function __construct( $admin_header_callback = '', $admin_image_div_callback = '', ?WP_Request_Environment $request_environment = null ) {
		$this->request_environment = $request_environment;

		$this->admin_header_callback    = $admin_header_callback;
		$this->admin_image_div_callback = $admin_image_div_callback;

		WP_Plugin_Functions::add_action( 'admin_menu', array( $this, 'init' ) );

		WP_Plugin_Functions::add_action( 'wp_ajax_custom-background-add', array( $this, 'ajax_background_add' ) );

		// Unused since 3.5.0.
		WP_Plugin_Functions::add_action( 'wp_ajax_set-background-image', array( $this, 'wp_set_background_image' ) );
	}

	/**
	 * Sets up the hooks for the Custom Background admin page.
	 *
	 * @since 3.0.0
	 */
	public function init() {
		$page = WP_Admin_Plugin_Functions::add_theme_page(
			_x( 'Background', 'custom background' ),
			_x( 'Background', 'custom background' ),
			'edit_theme_options',
			'custom-background',
			array( $this, 'admin_page' )
		);

		if ( ! $page ) {
			return;
		}

		WP_Plugin_Functions::add_action( "load-{$page}", array( $this, 'admin_load' ) );
		WP_Plugin_Functions::add_action( "load-{$page}", array( $this, 'take_action' ), 49 );
		WP_Plugin_Functions::add_action( "load-{$page}", array( $this, 'handle_upload' ), 49 );

		if ( $this->admin_header_callback ) {
			WP_Plugin_Functions::add_action( "admin_head-{$page}", $this->admin_header_callback, 51 );
		}
	}

	/**
	 * Sets up the enqueue for the CSS & JavaScript files.
	 *
	 * @since 3.0.0
	 */
	public function admin_load() {
		\get_current_screen()->add_help_tab(
			array(
				'id'      => 'overview',
				'title'   => __( 'Overview' ),
				'content' =>
					'<p>' . __( 'You can customize the look of your site without touching any of your theme&#8217;s code by using a custom background. Your background can be an image or a color.' ) . '</p>' .
					'<p>' . __( 'To use a background image, simply upload it or choose an image that has already been uploaded to your Media Library by clicking the &#8220;Choose Image&#8221; button. You can display a single instance of your image, or tile it to fill the screen. You can have your background fixed in place, so your site content moves on top of it, or you can have it scroll with your site.' ) . '</p>' .
					'<p>' . __( 'You can also choose a background color by clicking the Select Color button and either typing in a legitimate HTML hex value, e.g. &#8220;#ff0000&#8221; for red, or by choosing a color using the color picker.' ) . '</p>' .
					'<p>' . __( 'Do not forget to click on the Save Changes button when you are finished.' ) . '</p>',
			)
		);

		\get_current_screen()->set_help_sidebar(
			'<p><strong>' . __( 'For more information:' ) . '</strong></p>' .
			'<p>' . __( '<a href="https://codex.wordpress.org/Appearance_Background_Screen">Documentation on Custom Background</a>' ) . '</p>' .
			'<p>' . __( '<a href="https://wordpress.org/support/forums/">Support forums</a>' ) . '</p>'
		);

		\wp_enqueue_media();
		WP_Functions_Wp_Scripts_Functions::wp_enqueue_script( 'custom-background' );
		WP_Functions_Wp_Styles_Functions::wp_enqueue_style( 'wp-color-picker' );
	}

	/**
	 * Executes custom background modification.
	 *
	 * @since 3.0.0
	 */
	public function take_action() {
		if ( empty( $this->get_request_environment()->data( 'form' ) ) ) {
			return;
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['reset-background'] ) ) {
			check_admin_referer( 'custom-background-reset', '_wpnonce-custom-background-reset' );

			WP_Theme_Functions::remove_theme_mod( 'background_image' );
			WP_Theme_Functions::remove_theme_mod( 'background_image_thumb' );

			$this->updated = true;
			return;
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['remove-background'] ) ) {
			// @todo Uploaded files are not removed here.
			check_admin_referer( 'custom-background-remove', '_wpnonce-custom-background-remove' );

			WP_Theme_Functions::set_theme_mod( 'background_image', '' );
			WP_Theme_Functions::set_theme_mod( 'background_image_thumb', '' );

			$this->updated = true;
			wp_safe_redirect( $this->get_request_environment()->data( 'form' )['_wp_http_referer'] );
			return;
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-preset'] ) ) {
			check_admin_referer( 'custom-background' );

			if ( in_array( $this->get_request_environment()->data( 'form' )['background-preset'], array( 'default', 'fill', 'fit', 'repeat', 'custom' ), true ) ) {
				$preset = $this->get_request_environment()->data( 'form' )['background-preset'];
			} else {
				$preset = 'default';
			}

			WP_Theme_Functions::set_theme_mod( 'background_preset', $preset );
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-position'] ) ) {
			check_admin_referer( 'custom-background' );

			$position = explode( ' ', $this->get_request_environment()->data( 'form' )['background-position'] );

			if ( in_array( $position[0], array( 'left', 'center', 'right' ), true ) ) {
				$position_x = $position[0];
			} else {
				$position_x = 'left';
			}

			if ( in_array( $position[1], array( 'top', 'center', 'bottom' ), true ) ) {
				$position_y = $position[1];
			} else {
				$position_y = 'top';
			}

			WP_Theme_Functions::set_theme_mod( 'background_position_x', $position_x );
			WP_Theme_Functions::set_theme_mod( 'background_position_y', $position_y );
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-size'] ) ) {
			check_admin_referer( 'custom-background' );

			if ( in_array( $this->get_request_environment()->data( 'form' )['background-size'], array( 'auto', 'contain', 'cover' ), true ) ) {
				$size = $this->get_request_environment()->data( 'form' )['background-size'];
			} else {
				$size = 'auto';
			}

			WP_Theme_Functions::set_theme_mod( 'background_size', $size );
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-repeat'] ) ) {
			check_admin_referer( 'custom-background' );

			$repeat = $this->get_request_environment()->data( 'form' )['background-repeat'];

			if ( 'no-repeat' !== $repeat ) {
				$repeat = 'repeat';
			}

			WP_Theme_Functions::set_theme_mod( 'background_repeat', $repeat );
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-attachment'] ) ) {
			check_admin_referer( 'custom-background' );

			$attachment = $this->get_request_environment()->data( 'form' )['background-attachment'];

			if ( 'fixed' !== $attachment ) {
				$attachment = 'scroll';
			}

			WP_Theme_Functions::set_theme_mod( 'background_attachment', $attachment );
		}

		if ( isset( $this->get_request_environment()->data( 'form' )['background-color'] ) ) {
			check_admin_referer( 'custom-background' );

			$color = preg_replace( '/[^0-9a-fA-F]/', '', $this->get_request_environment()->data( 'form' )['background-color'] );

			if ( strlen( $color ) === 6 || strlen( $color ) === 3 ) {
				WP_Theme_Functions::set_theme_mod( 'background_color', $color );
			} else {
				WP_Theme_Functions::set_theme_mod( 'background_color', '' );
			}
		}

		$this->updated = true;
	}

	/**
	 * Displays the custom background page.
	 *
	 * @since 3.0.0
	 */
	public function admin_page() {
		$background_image       = WP_Theme_Functions::get_background_image();
		$background_color       = WP_Theme_Functions::get_background_color();
		$background_styles      = '';
		$background_image_thumb = '';
		$background_position_x  = '';
		$background_position_y  = '';
		$background_size        = '';
		$background_repeat      = '';
		$background_attachment  = '';

		if ( $background_image ) {
			$background_position_x = WP_Theme_Functions::get_theme_mod( 'background_position_x', \get_theme_support( 'custom-background', 'default-position-x' ) );
			$background_position_y = WP_Theme_Functions::get_theme_mod( 'background_position_y', \get_theme_support( 'custom-background', 'default-position-y' ) );
			$background_size       = WP_Theme_Functions::get_theme_mod( 'background_size', \get_theme_support( 'custom-background', 'default-size' ) );
			$background_repeat     = WP_Theme_Functions::get_theme_mod( 'background_repeat', \get_theme_support( 'custom-background', 'default-repeat' ) );
			$background_attachment = WP_Theme_Functions::get_theme_mod( 'background_attachment', \get_theme_support( 'custom-background', 'default-attachment' ) );
		}

		if ( ! $this->admin_image_div_callback ) {
			if ( $background_color ) {
				$background_styles .= 'background-color: ' . WP_Formatting_Functions::maybe_hash_hex_color( $background_color ) . ';';
			}

			$background_image_thumb = $background_image;
			if ( $background_image_thumb ) {
				$background_image_thumb = WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::set_url_scheme( WP_Theme_Functions::get_theme_mod( 'background_image_thumb', str_replace( '%', '%%', $background_image_thumb ) ) ) );

				// Background-image URL must be single quote, see below.
				$background_styles .= " background-image: url('$background_image_thumb');"
				. " background-size: $background_size;"
				. " background-position: $background_position_x $background_position_y;"
				. " background-repeat: $background_repeat;"
				. " background-attachment: $background_attachment;";
			}
		}

		$response = WP_Page_Response::for_view(
			ABSPATH . 'views/wp-admin/custom-background.php',
			array(
				'background_image'       => $background_image,
				'background_color'       => $background_color,
				'background_styles'      => $background_styles,
				'background_image_thumb' => $background_image_thumb,
				'background_position_x'  => $background_position_x,
				'background_position_y'  => $background_position_y,
				'background_size'        => $background_size,
				'background_repeat'      => $background_repeat,
				'background_attachment'  => $background_attachment,
				'preview_callback'       => $this->admin_image_div_callback,
				'updated'                => $this->updated,
				'default_image'          => \get_theme_support( 'custom-background', 'default-image' ),
				'has_default_color'      => \current_theme_supports( 'custom-background', 'default-color' ),
				'default_color_value'    => \get_theme_support( 'custom-background', 'default-color' ),
			)
		);
		$response->send();
	}

	/**
	 * Handles an Image upload for the background image.
	 *
	 * @since 3.0.0
	 */
	public function handle_upload() {
		if ( empty( $this->get_request_environment()->data( 'files' ) ) ) {
			return;
		}

		check_admin_referer( 'custom-background-upload', '_wpnonce-custom-background-upload' );

		$overrides = array( 'test_form' => false );

		$uploaded_file = $this->get_request_environment()->data( 'files' )['import'];
		$wp_filetype   = WP_Functions_Functions::wp_check_filetype_and_ext( $uploaded_file['tmp_name'], $uploaded_file['name'] );
		if ( ! WP_Post_Functions::wp_match_mime_types( 'image', $wp_filetype['type'] ) ) {
			\wp_die( __( 'The uploaded file is not a valid image. Please try again.' ) );
		}

		$file = WP_Admin_File_Functions::wp_handle_upload( $uploaded_file, $overrides );

		if ( isset( $file['error'] ) ) {
			\wp_die( $file['error'] );
		}

		$url      = $file['url'];
		$type     = $file['type'];
		$file     = $file['file'];
		$filename = WP_Formatting_Functions::wp_basename( $file );

		// Construct the attachment array.
		$attachment = array(
			'post_title'     => $filename,
			'post_content'   => $url,
			'post_mime_type' => $type,
			'guid'           => $url,
			'context'        => 'custom-background',
		);

		// Save the data.
		$id = WP_Post_Functions::wp_insert_attachment( $attachment, $file );

		// Add the metadata.
		WP_Post_Functions::wp_update_attachment_metadata( $id, WP_Admin_Image_Functions::wp_generate_attachment_metadata( $id, $file ) );
		WP_Post_Functions::update_post_meta( $id, '_wp_attachment_is_custom_background', \get_option( 'stylesheet' ) );

		WP_Theme_Functions::set_theme_mod( 'background_image', WP_Formatting_Functions::sanitize_url( $url ) );

		$thumbnail = WP_Media_Functions::wp_get_attachment_image_src( $id, 'thumbnail' );
		WP_Theme_Functions::set_theme_mod( 'background_image_thumb', WP_Formatting_Functions::sanitize_url( $thumbnail[0] ) );

		/** This filter is documented in wp-admin/includes/class-custom-image-header.php */
		$file = apply_filters( 'wp_create_file_in_uploads', $file, $id ); // For replication.

		$this->updated = true;
	}

	/**
	 * Handles Ajax request for adding custom background context to an attachment.
	 *
	 * Triggers when the user adds a new background image from the
	 * Media Manager.
	 *
	 * @since 4.1.0
	 *
	 * @return never
	 */
	public function ajax_background_add() {
		check_ajax_referer( 'background-add', 'nonce' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		$attachment_id = WP_Load_Functions::absint( $this->get_request_environment()->data( 'form' )['attachment_id'] );
		if ( $attachment_id < 1 ) {
			WP_Functions_Functions::wp_send_json_error();
		}

		WP_Post_Functions::update_post_meta( $attachment_id, '_wp_attachment_is_custom_background', WP_Theme_Functions::get_stylesheet() );

		WP_Functions_Functions::wp_send_json_success();
	}

	/**
	 * @since 3.4.0
	 * @deprecated 3.5.0
	 *
	 * @param array $form_fields An array of attachment form fields.
	 * @return array Unmodified form fields.
	 */
	public function attachment_fields_to_edit( $form_fields ) {
		return $form_fields;
	}

	/**
	 * @since 3.4.0
	 * @deprecated 3.5.0
	 *
	 * @param array $tabs An array of media upload tabs.
	 * @return array Unmodified upload tabs.
	 */
	public function filter_upload_tabs( $tabs ) {
		return $tabs;
	}

	/**
	 * @since 3.4.0
	 * @deprecated 3.5.0
	 *
	 * @return never
	 */
	public function wp_set_background_image() {
		check_ajax_referer( 'custom-background' );

		if ( ! WP_Capabilities_Functions::current_user_can( 'edit_theme_options' ) || ! isset( $this->get_request_environment()->data( 'form' )['attachment_id'] ) ) {
			exit;
		}

		$attachment_id = WP_Load_Functions::absint( $this->get_request_environment()->data( 'form' )['attachment_id'] );

		$sizes = array_keys(
			/** This filter is documented in wp-admin/includes/media.php */
			apply_filters(
				'image_size_names_choose',
				array(
					'thumbnail' => __( 'Thumbnail' ),
					'medium'    => __( 'Medium' ),
					'large'     => __( 'Large' ),
					'full'      => __( 'Full Size' ),
				)
			)
		);

		$size = 'thumbnail';
		if ( in_array( $this->get_request_environment()->data( 'form' )['size'], $sizes, true ) ) {
			$size = WP_Formatting_Functions::esc_attr( $this->get_request_environment()->data( 'form' )['size'] );
		}

		WP_Post_Functions::update_post_meta( $attachment_id, '_wp_attachment_is_custom_background', \get_option( 'stylesheet' ) );

		$url       = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, $size );
		$thumbnail = WP_Media_Functions::wp_get_attachment_image_src( $attachment_id, 'thumbnail' );
		WP_Theme_Functions::set_theme_mod( 'background_image', WP_Formatting_Functions::sanitize_url( $url[0] ) );
		WP_Theme_Functions::set_theme_mod( 'background_image_thumb', WP_Formatting_Functions::sanitize_url( $thumbnail[0] ) );
		exit;
	}
}
