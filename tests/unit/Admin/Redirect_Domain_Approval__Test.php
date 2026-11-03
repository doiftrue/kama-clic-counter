<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;

use KamaClickCounter\Admin\Redirect_Domain_Approval;

class Redirect_Domain_Approval__Test extends KCCTestCase {

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__requires_manage_options(): void {
		\WP_Mock::userFunction( 'current_user_can', [ 'args' => [ 'manage_options' ], 'return' => false ] );
		\WP_Mock::userFunction( 'wp_die', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'forbidden' );
		} ] );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$this->expectExceptionMessage( 'forbidden' );
		$this->make_approval( $container ?? null )->_approve();
	}

	/** @covers Redirect_Domain_Approval::_approve */
	public function test__approve__requires_nonce(): void {
		\WP_Mock::userFunction( 'current_user_can', [ 'args' => [ 'manage_options' ], 'return' => true ] );
		\WP_Mock::userFunction( 'check_admin_referer', [ 'args' => [ 'kcc_approve_domain' ], 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'bad nonce' );
		} ] );
		\WP_Mock::userFunction( 'update_option', [ 'times' => 0 ] );
		$this->expectExceptionMessage( 'bad nonce' );
		$this->make_approval( $container ?? null )->_approve();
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
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		$container->get( Admin::class );
		$old_post = $_POST;
		$_POST = [ 'bulk_approve' => '1', 'domains' => [ 'ONE.example', 'two.example' ], 'domain_page' => 2 ];
		try {
			$this->expectExceptionMessage( 'redirected' );
			$this->make_approval( $container ?? null )->_approve();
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
			$this->make_approval( $container ?? null )->_approve();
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
		$container = new Container();
		$container->set( Plugin::class, $plugin );
		$container->set( Options::class, new Options() );
		\WP_Mock::userFunction( __NAMESPACE__ . '\\container' )->andReturn( $container );
		$container->get( Admin::class );
		$old_post = $_POST;
		$_POST = [ 'domain' => 'single.example', 'domains' => [ 'checked.example' ] ];
		try {
			$this->expectExceptionMessage( 'redirected' );
			$this->make_approval( $container ?? null )->_approve();
		}
		finally {
			$_POST = $old_post;
		}
	}


	private function make_approval( ?Container $container ): Redirect_Domain_Approval {
		if( $container ){
			return $container->get( Redirect_Domain_Approval::class );
		}

		return new Redirect_Domain_Approval(
			$this->createMock( Plugin::class ),
			$this->createMock( Admin::class ),
			$this->createMock( \KamaClickCounter\Redirect_Domain_Review::class )
		);
	}

}
