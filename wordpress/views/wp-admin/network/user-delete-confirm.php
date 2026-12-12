<?php
/**
 * Network user deletion confirmation.
 *
 * @package WordPress
 * @subpackage Multisite
 */

echo '<div class="wrap">';
\confirm_delete_users( $users );
echo '</div>';
