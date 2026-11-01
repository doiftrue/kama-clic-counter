<?php

namespace KamaClickCounter;

class Options__Test extends KCCTestCase {

	/**
	 * @covers Options::sanitize
	 * @covers Options::update_option
	 */
	public function test__update_option__normalizes_domains(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ Options::OPTION_NAME, [ 'allowed_redirect_domains' => "example.com\nxn--e1afmkfd.xn--p1ai" ] ],
			'times' => 1, 'return' => true,
		] );
		$this->assertTrue( ( new Options() )->update_option( [ 'allowed_redirect_domains' => [ 'EXAMPLE.COM.', 'пример.рф', 'example.com' ] ] ) );
	}

	/**
	 * @covers Options::sanitize
	 * @covers Options::update_option
	 */
	public function test__update_option__skips_invalid_domains(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ Options::OPTION_NAME, [ 'allowed_redirect_domains' => 'trusted.example' ] ],
			'times' => 1, 'return' => true,
		] );
		$this->assertTrue( ( new Options() )->update_option( [
			'allowed_redirect_domains' => [ 'https://example.com/path', 'trusted.example', 'invalid..example' ],
		] ) );
	}

}
