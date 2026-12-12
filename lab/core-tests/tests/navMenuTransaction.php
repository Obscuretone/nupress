<?php

/** @group nupress */
class Tests_Nupress_Nav_Menu_Transaction extends WP_UnitTestCase {
	public function test_cleanup_keeps_recent_draft_menu_items() {
		global $wpdb;

		$expired = self::factory()->post->create( array( 'post_type' => 'nav_menu_item', 'post_status' => 'draft' ) );
		$recent  = self::factory()->post->create( array( 'post_type' => 'nav_menu_item', 'post_status' => 'draft' ) );
		update_post_meta( $expired, '_menu_item_orphaned', time() - DAY_IN_SECONDS * ( EMPTY_TRASH_DAYS + 1 ) );
		update_post_meta( $recent, '_menu_item_orphaned', time() );

		WP_Nav_Menu_Transaction::delete_expired_orphans( $wpdb );

		$this->assertNull( get_post( $expired ) );
		$this->assertSame( 'draft', get_post_status( $recent ) );
	}

	public function test_admin_save_persists_auto_add_even_when_no_errors_are_yielded() {
		$menu_id = wp_create_nav_menu( 'Nupress transaction test menu' );
		$values  = array( 'auto-add-pages' => '1' );

		$messages = WP_Admin_Nav_Menu_Functions::wp_nav_menu_update_menu_items( $values, $menu_id, 'Nupress transaction test menu' );

		$this->assertCount( 1, $messages );
		$this->assertContains( $menu_id, get_option( 'nav_menu_options' )['auto_add'] );
	}
}
