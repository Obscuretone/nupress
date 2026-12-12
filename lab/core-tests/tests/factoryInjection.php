<?php
/**
 * Regression tests for dependency injection in nupress.
 *
 * @group nupress
 */
class Tests_Nupress_FactoryInjection extends WP_UnitTestCase {
	public function test_current_time_uses_injected_clock_and_timezone() {
		$zones = array();
		$clock = static function ( $time, $timezone ) {
			return new DateTime( '2026-01-02 03:04:05', $timezone );
		};
		$create_timezone = static function ( $name ) use ( &$zones ) {
			$zones[] = $name;
			return new DateTimeZone( $name );
		};

		$result = WP_Functions_Functions::current_time( 'mysql', true, $create_timezone, $clock );

		$this->assertSame( '2026-01-02 03:04:05', $result );
		$this->assertSame( array( 'UTC' ), $zones );
	}

	public function test_json_cleanup_uses_object_factory_for_nested_objects() {
		$objects = array();
		$create_object = static function () use ( &$objects ) {
			$object = new stdClass();
			$objects[] = $object;
			return $object;
		};
		$value = (object) array( 'nested' => (object) array( 'example' => 'value' ) );

		$result = WP_Functions_Functions::_wp_json_sanity_check( $value, 2, $create_object );

		$this->assertCount( 2, $objects );
		$this->assertSame( $objects[0], $result );
		$this->assertSame( $objects[1], $result->nested );
		$this->assertSame( 'value', $result->nested->example );
	}

	public function test_post_type_creates_its_rest_controller_once() {
		$calls = array();
		$create_controller = static function ( $class, $name ) use ( &$calls ) {
			$calls[] = array( $class, $name );
			return new $class( $name );
		};
		$post_type = new WP_Post_Type( 'post', array( 'show_in_rest' => true ), create_rest_controller: $create_controller );

		$controller = $post_type->get_rest_controller();

		$this->assertInstanceOf( WP_REST_Posts_Controller::class, $controller );
		$this->assertSame( $controller, $post_type->get_rest_controller() );
		$this->assertSame( array( array( WP_REST_Posts_Controller::class, 'post' ) ), $calls );
	}

	public function test_session_factory_preserves_protected_constructor_access() {
		$filter = static fn () => Nupress_Fixture_Session_Manager::class;
		add_filter( 'session_token_manager', $filter );

		try {
			$manager = WP_Session_Tokens::get_instance( 17 );

			$this->assertInstanceOf( Nupress_Fixture_Session_Manager::class, $manager );
			$this->assertSame( 17, $manager->fixture_user_id );
		} finally {
			remove_filter( 'session_token_manager', $filter );
		}
	}
}

class Nupress_Fixture_Session_Manager extends WP_User_Meta_Session_Tokens {
	public $fixture_user_id;

	protected function __construct( $user_id ) {
		parent::__construct( $user_id );
		$this->fixture_user_id = $user_id;
	}
}
