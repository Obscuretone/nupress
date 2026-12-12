<?php
/**
 * Revision comparison administration view.
 *
 * @package WordPress
 * @subpackage Administration
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


?>

<div class="wrap">
	<h1 class="long-header"><?php echo $h1; ?></h1>
	<?php echo $return_to_post; ?>
</div>
<?php
\wp_print_revision_templates();

require_once ABSPATH . 'wp-admin/admin-footer.php';
