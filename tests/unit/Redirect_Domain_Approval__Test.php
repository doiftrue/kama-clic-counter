<?php

namespace KamaClickCounter;

class Redirect_Domain_Approval__Test extends KCCTestCase {

	/** @covers Redirect_Domain_Approval::pending */
	public function test__pending__ignores_untracked_content_urls(): void {
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ Options::OPTION_NAME, [] ], 'return' => [ 'allowed_redirect_domains' => 'trusted.example' ] ] );
		\WP_Mock::userFunction( 'get_option', [ 'args' => [ 'kcc_pending_domains', [] ], 'return' => [ 'long.example' => [], 'trusted.example' => [], 'clicked.example' => [ [ 'url' => 'https://clicked.example/file', 'label' => 'Blocked request', 'post_id' => 0 ] ] ] ] );
		$plugin->opt = new Options();
		\WP_Mock::userFunction( __NAMESPACE__ . '\\plugin' )->andReturn( $plugin );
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
			$this->assertSame( [ 'clicked.example', 'customport.example', 'downloads.example', 'long.example' ], array_keys( ( new Redirect_Domain_Approval() )->pending() ) );
		}
		finally {
			$GLOBALS['wpdb'] = $old_wpdb;
		}
	}

	/** @covers Redirect_Domain_Approval::queue_domain_for_review */
	public function test__queue_domain_for_review__ignores_invalid_destinations(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$plugin->opt = new Options();
		\WP_Mock::userFunction( __NAMESPACE__ . '\\plugin' )->andReturn( $plugin );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$review = new Redirect_Domain_Approval();
		foreach( [ 'http://1', 'http://123.456', 'http://localhost', 'ftp://files.example/file', 'https://user@files.example/file' ] as $url ){
			$review->queue_domain_for_review( $url );
		}
		$this->assertTrue( true );
	}

	/** @covers Redirect_Domain_Approval::queue_domain_for_review */
	public function test__queue_domain_for_review__keeps_domain_without_long_url(): void {
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$plugin->opt = new Options();
		\WP_Mock::userFunction( __NAMESPACE__ . '\\plugin' )->andReturn( $plugin );
		\WP_Mock::userFunction( 'update_option', [
			'args' => [ 'kcc_pending_domains', [ 'long.example' => [] ], false ],
			'times' => 1,
			'return' => function( $name, $queue ) {
				$this->assertSame( [ 'long.example' => [] ], $queue );
				return true;
			},
		] );
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 1 ] );
		( new Redirect_Domain_Approval() )->queue_domain_for_review( 'https://long.example/' . str_repeat( 'a', 2048 ) );
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__requires_manage_options(): void {
		\WP_Mock::userFunction( 'current_user_can', [ 'args' => [ 'manage_options' ], 'return' => false ] );
		\WP_Mock::userFunction( 'wp_die', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'forbidden' );
		} ] );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$this->expectExceptionMessage( 'forbidden' );
		( new Redirect_Domain_Approval() )->_approve();
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__requires_nonce(): void {
		\WP_Mock::userFunction( 'current_user_can', [ 'args' => [ 'manage_options' ], 'return' => true ] );
		\WP_Mock::userFunction( 'check_admin_referer', [ 'args' => [ 'kcc_approve_domain' ], 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'bad nonce' );
		} ] );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$this->expectExceptionMessage( 'bad nonce' );
		( new Redirect_Domain_Approval() )->_approve();
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__bulk_saves_selected_domains(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		\WP_Mock::userFunction( 'check_admin_referer', [ 'args' => [ 'kcc_approve_domain' ], 'times' => 1 ] );
		\WP_Mock::userFunction( 'get_option' )->andReturn( [ 'allowed_redirect_domains' => 'existing.example' ] );
		\WP_Mock::userFunction( 'update_option', [ 'args' => [ Options::OPTION_NAME, [
			'allowed_redirect_domains' => "existing.example\none.example\ntwo.example",
		] ], 'times' => 1, 'return' => true ] );
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 1 ] );
		\WP_Mock::userFunction( 'admin_url' )->andReturn( 'http://kcc.loc/admin.php?page=kama-click-counter' );
		\WP_Mock::userFunction( 'wp_safe_redirect', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'redirected' );
		} ] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$plugin->opt = new Options();
		$plugin->admin = new Admin();
		\WP_Mock::userFunction( __NAMESPACE__ . '\\plugin' )->andReturn( $plugin );
		$old_post = $_POST;
		$_POST = [ 'bulk_approve' => '1', 'domains' => [ 'ONE.example', 'two.example' ], 'domain_page' => 2 ];
		try {
			$this->expectExceptionMessage( 'redirected' );
			( new Redirect_Domain_Approval() )->_approve();
		}
		finally {
			$_POST = $old_post;
		}
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__bulk_rejects_invalid_domain_without_saving(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		\WP_Mock::userFunction( 'check_admin_referer' )->andReturn( true );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		\WP_Mock::userFunction( 'wp_die', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'invalid domain' );
		} ] );
		$old_post = $_POST;
		$_POST = [ 'bulk_approve' => '1', 'domains' => [ 'valid.example', 'http://1' ] ];
		try {
			$this->expectExceptionMessage( 'invalid domain' );
			( new Redirect_Domain_Approval() )->_approve();
		}
		finally {
			$_POST = $old_post;
		}
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__single_button_ignores_checked_domains(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		\WP_Mock::userFunction( 'check_admin_referer' )->andReturn( true );
		\WP_Mock::userFunction( 'get_option' )->andReturn( [ 'allowed_redirect_domains' => '' ] );
		\WP_Mock::userFunction( 'update_option', [ 'args' => [ Options::OPTION_NAME, [
			'allowed_redirect_domains' => 'single.example',
		] ], 'times' => 1, 'return' => true ] );
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 1 ] );
		\WP_Mock::userFunction( 'admin_url' )->andReturn( 'http://kcc.loc/admin.php?page=kama-click-counter' );
		\WP_Mock::userFunction( 'wp_safe_redirect', [ 'return' => static function() {
			throw new \RuntimeException( 'redirected' );
		} ] );
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$plugin->opt = new Options();
		$plugin->admin = new Admin();
		\WP_Mock::userFunction( __NAMESPACE__ . '\\plugin' )->andReturn( $plugin );
		$old_post = $_POST;
		$_POST = [ 'domain' => 'single.example', 'domains' => [ 'checked.example' ] ];
		try {
			$this->expectExceptionMessage( 'redirected' );
			( new Redirect_Domain_Approval() )->_approve();
		}
		finally {
			$_POST = $old_post;
		}
	}

	/**
	 * @covers Redirect_Domain_Approval::_option_updated
	 * @covers Redirect_Domain_Approval::clear_cache
	 */
	public function test__option_updated__invalidates_review(): void {
		\WP_Mock::userFunction( 'delete_transient', [ 'args' => [ 'kcc_domain_review_v2' ], 'times' => 2 ] );
		$review = new Redirect_Domain_Approval();
		$review->_option_updated( Options::OPTION_NAME );
		$review->_option_updated( 'home' );
		$review->_option_updated( 'unrelated_option' );
		$this->assertTrue( true );
	}

}
