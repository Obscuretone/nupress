<?php
/**
 * All Settings administration view.
 *
 * @package WordPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>

<div class="wrap">
	<h1><?php esc_html_e( 'All Settings' ); ?></h1>

	<?php
	WP_Functions_Functions::wp_admin_notice(
		'<strong>' . __( 'Warning:' ) . '</strong> ' . __( 'This page allows direct access to your site settings. You can break things here. Please be cautious!' ),
		array(
			'type' => 'warning',
		)
	);
	?>
	<form name="form" action="options.php" method="post" id="all-options">
		<?php WP_Functions_Functions::wp_nonce_field( 'options-options' ); ?>
		<input type="hidden" name="action" value="update" />
		<input type="hidden" name="option_page" value="options" />
		<table class="form-table" role="presentation">
<?php
foreach ( $rows as $row ) :
	$value    = $row['value'];
	$disabled = $row['disabled'];
	$class = 'all-options';

	if ( $disabled ) {
		$class .= ' disabled';
	}

	$name = WP_Formatting_Functions::esc_attr( $row['name'] );
	?>
<tr>
	<th scope="row"><label for="<?php echo $name; ?>"><?php echo WP_Formatting_Functions::esc_html( $row['name'] ); ?></label></th>
<td>
	<?php if ( str_contains( $value, "\n" ) ) : ?>
		<textarea class="<?php echo $class; ?>" name="<?php echo $name; ?>" id="<?php echo $name; ?>" cols="30" rows="5"><?php echo WP_Formatting_Functions::esc_textarea( $value ); ?></textarea>
	<?php else : ?>
		<input class="regular-text <?php echo $class; ?>" type="text" name="<?php echo $name; ?>" id="<?php echo $name; ?>" value="<?php echo WP_Formatting_Functions::esc_attr( $value ); ?>"<?php WP_General_Template_Functions::disabled( $disabled, true ); ?> />
	<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</table>

<input type="hidden" name="page_options" value="<?php echo WP_Formatting_Functions::esc_attr( implode( ',', $options_to_update ) ); ?>" />

<?php WP_Admin_Template_Functions::submit_button( __( 'Save Changes' ), 'primary', 'Update' ); ?>

</form>
</div>

<?php
require_once ABSPATH . 'wp-admin/admin-footer.php';
