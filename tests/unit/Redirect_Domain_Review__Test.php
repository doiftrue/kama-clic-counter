<?php

namespace KamaClickCounter;

class Redirect_Domain_Review__Test extends KCCTestCase {

	/** @covers Redirect_Domain_Review::set_status */
	public function test__set_status__changes_decision(): void {
		$stored = [ 'move.example' => 'allowed' ];
		\WP_Mock::userFunction( 'get_option', [
			'return' => static function( $name ) use ( & $stored ) { return $name === Options::DOMAIN_RULES_OPTION ? $stored : []; },
		] );
		\WP_Mock::userFunction( 'update_option', [
			'times' => 2,
			'return' => static function( $key, $value ) use ( & $stored ) { $stored = $value; return true; },
		] );
		$options = new Options();
		$policy = new Redirect_Policy( $options );
		$review = new Redirect_Domain_Review( $options, $policy );
		foreach( [ 'denied', 'allowed' ] as $status ){
			$this->assertTrue( $review->set_status( [ 'move.example' ], $status ) );
			$this->assertSame( $status, $policy->domain_status( 'move.example' ) );
			$this->assertSame( [ 'move.example' => $status ], $stored );
		}
	}

	/** @covers Redirect_Domain_Review::all */
	public function test__all__combines_cached_links_with_current_rules(): void {
		$stored = [];
		\WP_Mock::userFunction( 'get_option', [
			'return' => static function( $name ) use ( & $stored ) { return $name === Options::DOMAIN_RULES_OPTION ? $stored : []; },
		] );
		\WP_Mock::userFunction( 'update_option', [
			'return' => static function( $key, $value ) use ( & $stored ) { $stored = $value; return true; },
		] );
		$sources = [ 'link.example' => [ [ 'url' => 'https://link.example/', 'label' => '#1' ] ] ];
		\WP_Mock::userFunction( 'get_transient', [ 'return' => $sources ] );
		$options = new Options();
		$policy = new Redirect_Policy( $options );
		$review = new Redirect_Domain_Review( $options, $policy );

		$this->assertSame( [ 'link.example' ], array_keys( $review->pending() ) );
		$this->assertTrue( $review->set_status( [ 'link.example', 'saved.example' ], 'denied' ) );
		$this->assertSame( $sources + [ 'saved.example' => [] ], $review->all() );
		$this->assertSame( [], $review->pending() );
	}

	/** @covers Redirect_Domain_Review::pending */
	public function test__pending__ignores_untracked_content_urls(): void {
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ Options::DOMAIN_RULES_OPTION, [] ], 'return' => [ 'trusted.example' => 'allowed', 'downloads.example' => 'denied', 'saved.example' => 'allowed' ] ] );
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ Options::OPTION_NAME, [] ], 'return' => [] ] );
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		\WP_Mock::userFunction( 'get_transient' )->andReturn( false );
		\WP_Mock::userFunction( 'set_transient', [ 'return' => function( $key, $value, $expiration ) {
			$this->assertSame( DAY_IN_SECONDS, $expiration );
			return true;
		} ] );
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
					(object) [ 'in_post' => 0, 'link_id' => 1, 'link_url' => '//downloads.example/file.zip' ],
					(object) [ 'in_post' => 42, 'link_id' => 7, 'link_url' => '//downloads.example/file.zip' ],
					(object) [ 'in_post' => 0, 'link_id' => 2, 'link_url' => '//kcc.loc/local.zip' ],
					(object) [ 'in_post' => 0, 'link_id' => 4, 'link_url' => 'http://1' ],
					(object) [ 'in_post' => 0, 'link_id' => 5, 'link_url' => 'ftp://files.example/file.zip' ],
					(object) [ 'in_post' => 0, 'link_id' => 6, 'link_url' => 'https://customport.example:8443/file.zip' ],
					(object) [ 'in_post' => 0, 'link_id' => 3, 'link_url' => 'https://trusted.example:8443/file.zip' ],
				];
			}
		};
		try {
			$this->assertSame( [ 'customport.example' ], array_keys( ( $container->get( Redirect_Domain_Review::class ) )->pending() ) );
			$domains = $container->get( Redirect_Domain_Review::class )->all();
			$this->assertSame( [ 'customport.example', 'downloads.example', 'saved.example', 'trusted.example' ], array_keys( $domains ) );
			$this->assertSame( [ 0, 42 ], array_column( $domains['downloads.example'], 'post_id' ) );
			$this->assertSame( 'http://downloads.example/file.zip', $domains['downloads.example'][1]['url'] );
		}
		finally {
			$GLOBALS['wpdb'] = $old_wpdb;
		}
	}

	/**
	 * @covers Redirect_Domain_Review::_option_updated
	 * @covers Redirect_Domain_Review::clear_cache
	 */
	public function test__option_updated__invalidates_review(): void {
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v7' ], 'times' => 1 ] );
		$review = new Redirect_Domain_Review( $this->createMock( Options::class ), $this->createMock( Redirect_Policy::class ) );
		$review->_option_updated( Options::DOMAIN_RULES_OPTION );
		$review->_option_updated( 'home' );
		$review->_option_updated( 'unrelated_option' );
		$this->assertTrue( true );
	}

}
