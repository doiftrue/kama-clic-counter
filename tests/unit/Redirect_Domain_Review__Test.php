<?php

namespace KamaClickCounter;

class Redirect_Domain_Review__Test extends KCCTestCase {

	/** @covers Redirect_Domain_Review::pending */
	public function test__pending__ignores_untracked_content_urls(): void {
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ Options::OPTION_NAME, [] ], 'return' => [ 'allowed_redirect_domains' => 'trusted.example' ] ] );
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ 'kcc_pending_domains', [] ], 'return' => [ 'long.example' => [], 'trusted.example' => [], 'clicked.example' => [ [ 'url' => 'https://clicked.example/file', 'label' => 'Blocked request', 'post_id' => 0 ] ] ] ] );
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		\WP_Mock::userFunction( 'get_transient' )->andReturn( false );
		\WP_Mock::userFunction( 'set_transient' )->andReturn( true );
		$old_wpdb = $GLOBALS['wpdb'] ?? null;
		$GLOBALS['wpdb'] = new class {
			public string $posts = 'wp_posts';
			public string $kcc_clicks = 'wp_kcc_clicks';
			public function prepare( $sql, ...$args ) { return $sql; }
			public function get_results( $sql ) {
				if( strpos( $sql, 'FROM wp_posts' ) !== false ){
					return [ (object) [ 'ID' => 1, 'post_title' => 'Documentation', 'post_content' => '<code>http://yousite.com/IMAGE_URL.jpg</code>' ] ];
				}
				return [
					(object) [ 'link_id' => 1, 'link_url' => '//downloads.example/file.zip' ],
					(object) [ 'link_id' => 2, 'link_url' => '//kcc.loc/local.zip' ],
					(object) [ 'link_id' => 4, 'link_url' => 'http://1' ],
					(object) [ 'link_id' => 5, 'link_url' => 'ftp://files.example/file.zip' ],
					(object) [ 'link_id' => 6, 'link_url' => 'https://customport.example:8443/file.zip' ],
					(object) [ 'link_id' => 3, 'link_url' => 'https://trusted.example:8443/file.zip' ],
				];
			}
		};
		try {
			$this->assertSame( [ 'clicked.example', 'customport.example', 'downloads.example', 'long.example' ], array_keys( ( $container->get( Redirect_Domain_Review::class ) )->pending() ) );
		}
		finally {
			$GLOBALS['wpdb'] = $old_wpdb;
		}
	}

	/** @covers Redirect_Domain_Review::queue_domain_for_review */
	public function test__queue_domain_for_review__ignores_invalid_destinations(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$review = $container->get( Redirect_Domain_Review::class );
		foreach( [ 'http://1', 'http://123.456', 'http://localhost', 'ftp://files.example/file', 'https://user@files.example/file' ] as $url ){
			$review->queue_domain_for_review( $url );
		}
		$this->assertTrue( true );
	}

	/** @covers Redirect_Domain_Review::queue_domain_for_review */
	public function test__queue_domain_for_review__keeps_domain_without_long_url(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ 'kcc_pending_domains', [ 'long.example' => [] ], false ],
			'times' => 1,
			'return' => function( $name, $queue ) {
				$this->assertSame( [ 'long.example' => [] ], $queue );
				return true;
			},
		] );
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 1 ] );
		( $container->get( Redirect_Domain_Review::class ) )->queue_domain_for_review( 'https://long.example/' . str_repeat( 'a', 2048 ) );
	}

	/**
	 * @covers Redirect_Domain_Review::_option_updated
	 * @covers Redirect_Domain_Review::clear_cache
	 */
	public function test__option_updated__invalidates_review(): void {
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 2 ] );
		$review = new Redirect_Domain_Review( $this->createMock( Options::class ), $this->createMock( Redirect_Policy::class ) );
		$review->_option_updated( Options::OPTION_NAME );
		$review->_option_updated( 'home' );
		$review->_option_updated( 'unrelated_option' );
		$this->assertTrue( true );
	}

}
