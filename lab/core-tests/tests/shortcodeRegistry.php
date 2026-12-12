<?php
/**
 * @group nupress
 * @group shortcode
 */
class Tests_Nupress_ShortcodeRegistry extends WP_UnitTestCase {
	public function test_rendering_and_detection_use_the_supplied_registry() {
		$registry = array();
		$tag = 'nupress_registry_fixture';
		$input = '<span title="[nupress_registry_fixture]">[nupress_registry_fixture]</span>';

		WP_Shortcodes_Functions::add_shortcode( $registry, $tag, static fn () => 'first' );
		$this->assertTrue( WP_Shortcodes_Functions::has_shortcode( $registry, $input, $tag ) );
		$this->assertSame( '<span title="first">first</span>', WP_Shortcodes_Functions::do_shortcode( $registry, $input ) );
		$this->assertFalse( shortcode_exists( $tag ) );
	}

	public function test_removing_tags_only_changes_the_supplied_registry() {
		$first = array();
		$second = array();
		$tag = 'nupress_registry_fixture';
		$content = 'before [' . $tag . '] after';

		WP_Shortcodes_Functions::add_shortcode( $first, $tag, static fn () => 'first' );
		WP_Shortcodes_Functions::add_shortcode( $second, $tag, static fn () => 'second' );
		$this->assertSame( 'before  after', WP_Shortcodes_Functions::strip_shortcodes( $first, $content ) );

		WP_Shortcodes_Functions::remove_shortcode( $first, $tag );
		$this->assertSame( $content, WP_Shortcodes_Functions::strip_shortcodes( $first, $content ) );
		$this->assertSame( 'before second after', WP_Shortcodes_Functions::apply_shortcodes( $second, $content ) );

		WP_Shortcodes_Functions::remove_all_shortcodes( $second );
		$this->assertSame( $content, WP_Shortcodes_Functions::apply_shortcodes( $second, $content ) );
	}
}
