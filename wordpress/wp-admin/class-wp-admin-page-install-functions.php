<?php
/**
 * Implements functions declared in install.php.
 *
 * @package WordPress
 */

class WP_Admin_Page_Install_Functions {
	/** @see display_header() */
	public static function display_header( $body_classes = '' ) {
		header( 'Content-Type: text/html; charset=utf-8' );
		if ( \is_rtl() ) {
			$body_classes .= 'rtl';
		}
		if ( $body_classes ) {
			$body_classes = ' ' . $body_classes;
		}
		?>
<!DOCTYPE html>
<html <?php WP_General_Template_Functions::language_attributes(); ?>>
<head>
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta name="robots" content="noindex,nofollow" />
	<title><?php _e( 'WordPress &rsaquo; Installation' ); ?></title>
	<?php WP_General_Template_Functions::wp_admin_css( 'install', true ); ?>
</head>
<body class="wp-core-ui admin-color-modern<?php echo $body_classes; ?>">
<p id="logo"><?php _e( 'WordPress' ); ?></p>

	<?php
	}

	/** @see display_setup_form() */
	public static function display_setup_form( &$wpdb, &$wp_request_post, &$request_parameters, $error = null ) {
		$user_table = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->users ) ) ) !== null );

		// Ensure that sites appear in search engines by default.
		$blog_public = 1;
		if ( isset( $wp_request_post['weblog_title'] ) ) {
			$blog_public = isset( $wp_request_post['blog_public'] ) ? (int) $wp_request_post['blog_public'] : $blog_public;
		}

		$weblog_title = isset( $wp_request_post['weblog_title'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['weblog_title'] ) ) : '';
		$user_name    = isset( $wp_request_post['user_name'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['user_name'] ) ) : '';
		$admin_email  = isset( $wp_request_post['admin_email'] ) ? trim( WP_Formatting_Functions::wp_unslash( $wp_request_post['admin_email'] ) ) : '';

		if ( ! is_null( $error ) ) {
			?>
<h1><?php _ex( 'Welcome', 'Howdy' ); ?></h1>
<p class="message"><?php echo $error; ?></p>
<?php } ?>
<form id="setup" method="post" action="install.php?step=2" novalidate="novalidate">
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="weblog_title"><?php _e( 'Site Title' ); ?></label></th>
			<td><input name="weblog_title" type="text" id="weblog_title" size="25" value="<?php echo WP_Formatting_Functions::esc_attr( $weblog_title ); ?>" /></td>
		</tr>
		<tr>
			<?php if ( $user_table ) : ?>
				<th scope="row"><?php _e( 'Username' ); ?></th>
				<td>
					<?php _e( 'User(s) already exists.' ); ?>
					<input name="user_name" type="hidden" value="admin" />
				</td>
			<?php else : ?>
				<th scope="row"><label for="user_login"><?php _e( 'Username' ); ?></label></th>
				<td>
					<input name="user_name" type="text" id="user_login" size="25" aria-describedby="user-name-desc" value="<?php echo WP_Formatting_Functions::esc_attr( WP_Formatting_Functions::sanitize_user( $user_name, true ) ); ?>" />
					<p id="user-name-desc"><?php _e( 'Usernames can have only alphanumeric characters, spaces, underscores, hyphens, periods, and the @ symbol.' ); ?></p>
				</td>
			<?php endif; ?>
		</tr>
		<?php if ( ! $user_table ) : ?>
		<tr class="form-field form-required user-pass1-wrap">
			<th scope="row">
				<label for="pass1">
					<?php _e( 'Password' ); ?>
				</label>
			</th>
			<td>
				<div class="wp-pwd">
					<?php $initial_password = isset( $wp_request_post['admin_password'] ) ? stripslashes( $wp_request_post['admin_password'] ) : wp_generate_password( 18 ); ?>
					<div class="password-input-wrapper">
						<input type="password" name="admin_password" id="pass1" class="regular-text" autocomplete="new-password" spellcheck="false" data-reveal="1" data-pw="<?php echo WP_Formatting_Functions::esc_attr( $initial_password ); ?>" aria-describedby="pass-strength-result admin-password-desc" />
						<div id="pass-strength-result" aria-live="polite"></div>
					</div>
					<button type="button" class="button wp-hide-pw user-new-password-toggle hide-if-no-js" data-start-masked="<?php echo (int) isset( $wp_request_post['admin_password'] ); ?>" data-toggle="0" aria-label="<?php esc_attr_e( 'Hide password' ); ?>">
						<span class="dashicons dashicons-hidden"></span>
						<span class="text"><?php _e( 'Hide' ); ?></span>
					</button>
				</div>
				<p id="admin-password-desc"><span class="description important">
				<strong><?php _e( 'Important:' ); ?></strong>
				<?php /* translators: The non-breaking space prevents 1Password from thinking the text "log in" should trigger a password save prompt. */ ?>
				<?php _e( 'You will need this password to log&nbsp;in. Please store it in a secure location.' ); ?></span></p>
			</td>
		</tr>
		<tr class="form-field form-required user-pass2-wrap hide-if-js">
			<th scope="row">
				<label for="pass2"><?php _e( 'Repeat Password' ); ?></label>
			</th>
			<td>
				<input type="password" name="admin_password2" id="pass2" autocomplete="new-password" spellcheck="false" aria-describedby="admin-repeat-password-desc" />
				<p id="admin-repeat-password-desc">
					<span class="description important hide-if-js">
					<?php _e( 'You can leave both password fields empty and one will be auto-generated for you.' ); ?>
					</span>
				</p>
			</td>
		</tr>
		<tr class="pw-weak">
			<th scope="row"><?php _e( 'Confirm Password' ); ?></th>
			<td>
				<label>
					<input type="checkbox" name="pw_weak" class="pw-checkbox" />
					<?php _e( 'Confirm use of weak password' ); ?>
				</label>
			</td>
		</tr>
		<?php endif; ?>
		<tr>
			<th scope="row"><label for="admin_email"><?php _e( 'Your Email' ); ?></label></th>
			<td><input name="admin_email" type="email" id="admin_email" size="25" aria-describedby="admin-email-desc" value="<?php echo WP_Formatting_Functions::esc_attr( $admin_email ); ?>" />
			<p id="admin-email-desc"><?php _e( 'Double-check your email address before continuing.' ); ?></p></td>
		</tr>
		<?php
				$has_action_blog_privacy_selector = WP_Plugin_Functions::has_action( 'blog_privacy_selector' );
				$blog_privacy_selector_title      = $has_action_blog_privacy_selector ? __( 'Site visibility' ) : __( 'Search engine visibility' );
				$fieldset_aria_describedby        = $has_action_blog_privacy_selector ? ' aria-describedby="options-site-visibility-description"' : '';
			?>
		<tr>
			<th scope="row"><?php echo WP_Formatting_Functions::esc_html( $blog_privacy_selector_title ); ?></th>
			<td>
				<fieldset<?php echo $fieldset_aria_describedby; ?>>
					<legend class="screen-reader-text"><?php echo WP_Formatting_Functions::esc_html( $blog_privacy_selector_title ); ?></legend>
					<?php
						if ( $has_action_blog_privacy_selector ) {
							?>
						<input id="blog-public" type="radio" name="blog_public" value="1" <?php WP_General_Template_Functions::checked( 1, $blog_public ); ?> />
						<label for="blog-public"><?php _e( 'Allow search engines to index this site' ); ?></label><br />
						<input id="blog-norobots" type="radio" name="blog_public" value="0" <?php WP_General_Template_Functions::checked( 0, $blog_public ); ?> />
						<label for="blog-norobots"><?php _e( 'Discourage search engines from indexing this site' ); ?></label>
						<p id="options-site-visibility-description" class="description"><?php _e( 'Note: Discouraging search engines does not block access to your site &mdash; it is up to search engines to honor your request.' ); ?></p>
						<?php
							/** This action is documented in wp-admin/options-reading.php */
							do_action( 'blog_privacy_selector' );
						} else {
							?>
						<input name="blog_public" type="checkbox" id="blog_public" aria-describedby="options-site-visibility-description" value="0" <?php WP_General_Template_Functions::checked( 0, $blog_public ); ?> />
						<label for="blog_public"><?php _e( 'Discourage search engines from indexing this site' ); ?></label>
						<p id="options-site-visibility-description" class="description"><?php _e( 'It is up to search engines to honor this request.' ); ?></p>
					<?php } ?>
				</fieldset>
			</td>
		</tr>
	</table>
	<p class="step"><?php WP_Admin_Template_Functions::submit_button( __( 'Install WordPress' ), 'large', 'Submit', false, array( 'id' => 'submit' ) ); ?></p>
	<input type="hidden" name="language" value="<?php echo isset( $request_parameters['language'] ) ? WP_Formatting_Functions::esc_attr( $request_parameters['language'] ) : ''; ?>" />
</form>
	<?php
	}
}
