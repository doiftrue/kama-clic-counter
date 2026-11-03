<?php

namespace KamaClickCounter;

class Redirect_Policy__Test extends KCCTestCase {

	/**
	 * @covers Redirect_Policy::is_url_allowed
	 * @covers Redirect_Policy::absolute_url
	 * @covers Helpers::normalize_host
	 */
	public function test__is_url_allowed(): void {
		\WP_Mock::userFunction( 'get_option', [ 'return' => static function( $name ) { return $name === Options::DOMAIN_RULES_OPTION ? [ 'example.com' => 'allowed', 'xn--e1afmkfd.xn--p1ai' => 'allowed' ] : []; } ] );
		$policy = new Redirect_Policy( new Options() );
		foreach( [
			'https://example.com/file?x=1&y=2' => 'https://example.com/file?x=1&y=2',
			'https://EXAMPLE.COM./path' => 'https://EXAMPLE.COM./path',
			'//example.com/path' => 'http://example.com/path',
			'/local/file' => 'http://kcc.loc/local/file',
			'https://kcc.loc/file' => 'https://kcc.loc/file',
			'https://example.com:443/file' => 'https://example.com:443/file',
			'https://example.com:8443/' => 'https://example.com:8443/',
			'http://example.com:443/' => 'http://example.com:443/',
			'https://kcc.loc:8080/' => 'https://kcc.loc:8080/',
			'https://пример.рф/file' => 'https://пример.рф/file',
		] as $url => $expected ){
			$this->assertTrue( $policy->is_url_allowed( $url ), $url );
			$this->assertSame( $expected, $policy->normalize_dest_url( $url ), $url );
		}
		foreach( [
			'https://attacker.example/phishing', '//attacker.example/phishing',
			'https://example.com.attacker.org/', 'https://sub.example.com/',
			'https://example.com@attacker.org/', 'https://attacker.org@example.com/',
			'javascript:alert(1)', 'data:text/html,test', 'ftp://example.com/file',
			'https://example.com\\@attacker.org/', '/\\attacker.org/',
			"https://example.com/\r\nLocation:https://attacker.org/",
			'https://example%2ecom/', 'https:///example.com/', '',
		] as $url ){
			$this->assertFalse( $policy->is_url_allowed( $url ), $url );
		}
	}


	/** @covers Redirect_Policy::domain_status */
	public function test__domain_status__denied_is_reviewed_but_never_allowed(): void {
		\WP_Mock::userFunction( 'get_option', [ 'return' => static function( $name ) { return $name === Options::DOMAIN_RULES_OPTION ? [ 'trusted.example' => 'allowed', 'denied.example' => 'denied', 'conflict.example' => 'denied', 'kcc.loc' => 'denied' ] : []; } ] );
		$policy = new Redirect_Policy( new Options() );
		foreach( [ 'denied.example', 'conflict.example' ] as $domain ){
			$this->assertSame( 'denied', $policy->domain_status( $domain ) );
			$this->assertFalse( $policy->domain_needs_review( $domain ) );
			$this->assertFalse( $policy->is_url_allowed( 'https://' . $domain . ':8443/file' ) );
		}
		$this->assertTrue( $policy->is_url_allowed( 'https://kcc.loc:8080/' ) );
		$this->assertTrue( $policy->is_url_allowed( 'https://trusted.example/' ) );
		$this->assertTrue( $policy->domain_needs_review( 'unknown.example' ) );
	}

	/** @covers Counter::_redirect */
	public function test__redirect__unapproved_counts_before_warning(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		add_filter( 'kcc_blocked_redirect_template', function( $html, $url, $counter ) {
			$this->assertStringContainsString( '<a href="https://attacker.example/phishing"', $html );
			$this->assertSame( 'https://attacker.example/phishing', $url );
			$this->assertInstanceOf( Counter::class, $counter );
			return '<p>Custom warning</p>';
		}, 10, 3 );
		\WP_Mock::userFunction( 'wp_die', [ 'times' => 1, 'return' => function( $message ) {
			$this->assertSame( '<p>Custom warning</p>', $message );
			throw new \RuntimeException( 'blocked' );
		} ] );
		$counter = new class( ...$this->counter_dependencies() ) extends Counter {
			public array $counted = [];
			public function do_count( $url, $count = true ) {
				$this->counted = $url;
				return true;
			}
		};
		$old_get = $_GET;
		$old_uri = $_SERVER['REQUEST_URI'] ?? null;
		$_GET['kcccount'] = 'https://attacker.example/phishing';
		$_SERVER['REQUEST_URI'] = '/?kcccount=https://attacker.example/phishing';
		try {
			$this->expectExceptionMessage( 'blocked' );
			$counter->_redirect();
		}
		finally {
			remove_all_filters( 'kcc_blocked_redirect_template' );
			$this->assertSame( $_GET['kcccount'], $counter->counted['kcccount'] ?? null );
			$_GET = $old_get;
			$_SERVER['REQUEST_URI'] = $old_uri;
		}
	}

	/** @covers Counter::_redirect */
	public function test__redirect__unapproved_id_counts_before_warning(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		\WP_Mock::userFunction( 'wp_die', [ 'times' => 1, 'return' => function( $message ) {
			$this->assertStringContainsString( '<a href="http://attacker.example/phishing"', $message );
			throw new \RuntimeException( 'blocked ID' );
		} ] );
		$counter = new class( ...$this->counter_dependencies() ) extends Counter {
			public array $counted = [];
			public function get_link( $url, $clear_cache = false ): ?Link_Item {
				$link = ( new \ReflectionClass( Link_Item::class ) )->newInstanceWithoutConstructor();
				$link->link_url = '//attacker.example/phishing';
				return $link;
			}
			public function do_count( $url, $count = true ) {
				$this->counted = $url;
				return true;
			}
		};
		$old_get = $_GET;
		$old_uri = $_SERVER['REQUEST_URI'] ?? null;
		$_GET['kcccount'] = '123';
		$_SERVER['REQUEST_URI'] = '/?kcccount=123';
		try {
			$this->expectExceptionMessage( 'blocked ID' );
			$counter->_redirect();
		}
		finally {
			$this->assertSame( $_GET['kcccount'], $counter->counted['kcccount'] ?? null );
			$_GET = $old_get;
			$_SERVER['REQUEST_URI'] = $old_uri;
		}
	}

	/** @covers Counter::_redirect */
	public function test__redirect__invalid_destination_is_not_counted(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'wp_die', [
			'args' => [ 'Invalid destination URL: ', '', [ 'response' => 400 ] ],
			'times' => 1,
			'return' => function( $message ) {
				$this->assertSame( 'Invalid destination URL: ', $message );
				throw new \RuntimeException( 'invalid destination' );
			},
		] );
		$counter = new class( ...$this->counter_dependencies() ) extends Counter {
			public function do_count( $url, $count = true ) {
				throw new \LogicException( 'Invalid destinations must not be counted.' );
			}
		};
		$old_get = $_GET;
		$old_uri = $_SERVER['REQUEST_URI'] ?? null;
		$_GET['kcccount'] = 'https://user@example.com/file';
		$_SERVER['REQUEST_URI'] = '/?kcccount=https://user@example.com/file';
		$this->expectExceptionMessage( 'invalid destination' );
		try {
			$counter->_redirect();
		}
		finally {
			$_GET = $old_get;
			$_SERVER['REQUEST_URI'] = $old_uri;
		}
	}

	private function counter_dependencies(): array {
		$options = new Options();
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$policy = new Redirect_Policy( $options );
		return [ $options, $plugin, new Month_Clicks_Updater(), $policy ];
	}

}
