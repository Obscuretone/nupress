<?php
/**
 * Implements functions declared in theme-install.php.
 *
 * @package WordPress
 */

class WP_Admin_Theme_Install_Functions {
	/** @see display_themes() */
	public static function display_themes( &$wp_list_table ) {
		if ( ! isset( $wp_list_table ) ) {
			$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Theme_Install_List_Table' );
		}
		$wp_list_table->prepare_items();
		$wp_list_table->display();
	}

	/** @see install_theme_information() */
	public static function install_theme_information( &$wp_list_table, &$request_parameters ) {
		$theme = WP_Admin_Theme_Functions::themes_api( 'theme_information', array( 'slug' => WP_Formatting_Functions::wp_unslash( $request_parameters['theme'] ) ) );

		if ( WP_Load_Functions::is_wp_error( $theme ) ) {
			WP_Functions_Functions::wp_die( $theme );
		}

		WP_Admin_Template_Functions::iframe_header( __( 'Theme Installation' ) );
		if ( ! isset( $wp_list_table ) ) {
			$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Theme_Install_List_Table' );
		}
		$wp_list_table->theme_installer_single( $theme );
		WP_Admin_Template_Functions::iframe_footer();
		exit;
	}

	/** @see install_themes_feature_list() */
	public static function install_themes_feature_list() {
		WP_Functions_Functions::_deprecated_function( 'install_themes_feature_list', '3.1.0', 'get_theme_feature_list()' );

		$cache = WP_Option_Functions::get_transient( 'wporg_theme_feature_list' );
		if ( ! $cache ) {
			WP_Option_Functions::set_transient( 'wporg_theme_feature_list', array(), 3 * HOUR_IN_SECONDS );
		}

		if ( $cache ) {
			return $cache;
		}

		$feature_list = WP_Admin_Theme_Functions::themes_api( 'feature_list', array() );
		if ( WP_Load_Functions::is_wp_error( $feature_list ) ) {
			return array();
		}

		WP_Option_Functions::set_transient( 'wporg_theme_feature_list', $feature_list, 3 * HOUR_IN_SECONDS );

		return $feature_list;
	}

	/** @see install_theme_search_form() */
	public static function install_theme_search_form( &$request_parameters, $type_selector = true ) {
		$type = isset( $request_parameters['type'] ) ? WP_Formatting_Functions::wp_unslash( $request_parameters['type'] ) : 'term';
		$term = isset( $request_parameters['s'] ) ? WP_Formatting_Functions::wp_unslash( $request_parameters['s'] ) : '';
		if ( ! $type_selector ) {
			echo '<p class="install-help">' . __( 'Search for themes by keyword.' ) . '</p>';
		}
		?>
<form id="search-themes" method="get">
	<input type="hidden" name="tab" value="search" />
	<?php if ( $type_selector ) : ?>
	<label class="screen-reader-text" for="typeselector">
		<?php
			/* translators: Hidden accessibility text. */
			_e( 'Type of search' );
			?>
	</label>
	<select	name="type" id="typeselector">
	<option value="term" <?php WP_General_Template_Functions::selected( 'term', $type ); ?>><?php _e( 'Keyword' ); ?></option>
	<option value="author" <?php WP_General_Template_Functions::selected( 'author', $type ); ?>><?php _e( 'Author' ); ?></option>
	<option value="tag" <?php WP_General_Template_Functions::selected( 'tag', $type ); ?>><?php _ex( 'Tag', 'Theme Installer' ); ?></option>
	</select>
	<label class="screen-reader-text" for="s">
		<?php
			switch ( $type ) {
				case 'term':
					/* translators: Hidden accessibility text. */
					_e( 'Search by keyword' );
					break;
				case 'author':
					/* translators: Hidden accessibility text. */
					_e( 'Search by author' );
					break;
				case 'tag':
					/* translators: Hidden accessibility text. */
					_e( 'Search by tag' );
					break;
			}
			?>
	</label>
	<?php else : ?>
	<label class="screen-reader-text" for="s">
		<?php
			/* translators: Hidden accessibility text. */
			_e( 'Search by keyword' );
			?>
	</label>
	<?php endif; ?>
	<input type="search" name="s" id="s" size="30" value="<?php echo WP_Formatting_Functions::esc_attr( $term ); ?>" autofocus="autofocus" />
	<?php WP_Admin_Template_Functions::submit_button( __( 'Search' ), '', 'search', false ); ?>
</form>
	<?php
	}

	/** @see install_themes_dashboard() */
	public static function install_themes_dashboard() {
		\install_theme_search_form( false );
		?>
<h4><?php _e( 'Feature Filter' ); ?></h4>
<p class="install-help"><?php _e( 'Find a theme based on specific features.' ); ?></p>

<form method="get">
	<input type="hidden" name="tab" value="search" />
	<?php
		$feature_list = WP_Admin_Theme_Functions::get_theme_feature_list();
		echo '<div class="feature-filter">';

		foreach ( (array) $feature_list as $feature_name => $features ) {
			$feature_name = WP_Formatting_Functions::esc_html( $feature_name );
			echo '<div class="feature-name">' . $feature_name . '</div>';

			echo '<ol class="feature-group">';
			foreach ( $features as $feature => $feature_name ) {
				$feature_name = WP_Formatting_Functions::esc_html( $feature_name );
				$feature      = WP_Formatting_Functions::esc_attr( $feature );
				?>

<li>
	<input type="checkbox" name="features[]" id="feature-id-<?php echo $feature; ?>" value="<?php echo $feature; ?>" />
	<label for="feature-id-<?php echo $feature; ?>"><?php echo $feature_name; ?></label>
</li>

<?php	} ?>
</ol>
<br class="clear" />
		<?php
		}
		?>

</div>
<br class="clear" />
	<?php WP_Admin_Template_Functions::submit_button( __( 'Find Themes' ), '', 'search' ); ?>
</form>
	<?php
	}

	/** @see install_themes_upload() */
	public static function install_themes_upload() {
		?>
<p class="install-help"><?php _e( 'If you have a theme in a .zip format, you may install or update it by uploading it here.' ); ?></p>
<form method="post" enctype="multipart/form-data" class="wp-upload-form" action="<?php echo WP_Formatting_Functions::esc_url( WP_Link_Template_Functions::self_admin_url( 'update.php?action=upload-theme' ) ); ?>">
	<?php WP_Functions_Functions::wp_nonce_field( 'theme-upload' ); ?>
	<label class="screen-reader-text" for="themezip">
		<?php
			/* translators: Hidden accessibility text. */
			_e( 'Theme zip file' );
			?>
	</label>
	<input type="file" id="themezip" name="themezip" accept=".zip" />
	<?php WP_Admin_Template_Functions::submit_button( _x( 'Install Now', 'theme' ), '', 'install-theme-submit', false ); ?>
</form>
	<?php
	}

	/** @see display_theme() */
	public static function display_theme( &$wp_list_table, $theme ) {
		WP_Functions_Functions::_deprecated_function( 'display_theme', '3.4.0' );
		if ( ! isset( $wp_list_table ) ) {
			$wp_list_table = WP_Admin_List_Table_Functions::_get_list_table( 'WP_Theme_Install_List_Table' );
		}
		$wp_list_table->prepare_items();
		$wp_list_table->single_row( $theme );
	}
}
