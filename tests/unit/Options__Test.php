<?php

namespace KamaClickCounter;

class Options__Test extends KCCTestCase {

	/** @covers Options::reset_to_defaults */
	public function test__reset_to_defaults__preserves_domain_decisions(): void {
		$decisions = [ 'trusted.example' => 'allowed' ];
		\WP_Mock::userFunction( 'get_option', [ 'return' => static function( $name ) use ( $decisions ) {
			return $name === Options::DOMAIN_RULES_OPTION ? $decisions : [];
		} ] );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 1, 'return' => function( $name, $value ) {
			$this->assertSame( Options::OPTION_NAME, $name );
			$this->assertArrayNotHasKey( 'redirect_domain_rules', $value );
			return true;
		} ] );
		$options = new Options();
		$this->assertTrue( $options->reset_to_defaults() );
		$this->assertSame( $decisions, $options->redirect_domain_rules );
	}

	/**
	 * @covers Options::sanitize
	 * @covers Options::update_option
	 */
	public function test__update_option__normalizes_domains(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ Options::DOMAIN_RULES_OPTION, [ 'example.com' => 'allowed', 'xn--e1afmkfd.xn--p1ai' => 'denied' ] ],
			'times' => 1, 'return' => true,
		] );
		$this->assertTrue( ( new Options() )->update_option( [ 'redirect_domain_rules' => [ 'EXAMPLE.COM.' => 'allowed', 'пример.рф' => 'denied' ] ] ) );
	}

	/**
	 * @covers Options::sanitize
	 * @covers Options::update_option
	 */
	public function test__update_option__skips_invalid_domains(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ Options::DOMAIN_RULES_OPTION, [ 'trusted.example' => 'allowed' ] ],
			'times' => 1, 'return' => true,
		] );
		$this->assertTrue( ( new Options() )->update_option( [
			'redirect_domain_rules' => [ 'https://example.com/path' => 'allowed', 'trusted.example' => 'allowed', 'invalid..example' => 'denied', 'invalid-status.example' => 'pending' ],
		] ) );
	}

}
