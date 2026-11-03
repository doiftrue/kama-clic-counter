<?php

namespace KamaClickCounter;

use WP_Mock;
use \WP_Mock\Tools\TestCase;

class KCCTestCase extends TestCase {

	public function setUp(): void {
		WP_Mock::setUp();
		WP_Mock::userFunction( 'get_current_blog_id', [ 'return' => 1 ] );
	}

	public function tearDown(): void {
		WP_Mock::tearDown();
	}

	public static function setUpBeforeClass(): void {
	}

	public static function tearDownAfterClass(): void {
	}

}
