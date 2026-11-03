<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;

use KamaClickCounter\Admin\Redirect_Domain_Approval;

class Redirect_Domain_Approval__Test extends KCCTestCase {

	/** @covers Redirect_Domain_Approval::domain_badge */
	public function test__domain_badge__shows_count_and_hides_zero(): void {
		$badge = Redirect_Domain_Approval::domain_badge( 2 );
		$this->assertStringContainsString( '2 domains need a decision', $badge );
		$this->assertStringNotContainsString( 'hidden', $badge );
		$this->assertStringContainsString( 'hidden', Redirect_Domain_Approval::domain_badge( 0 ) );
	}

	/** @covers Redirect_Domain_Approval::_ajax_approve_domain */
	public function test__ajax_approve_domain__requires_manage_options(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( false );
		\WP_Mock::userFunction( 'wp_send_json_error', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'forbidden' );
		} ] );
		$this->expectExceptionMessage( 'forbidden' );
		$this->make_approval( null )->_ajax_approve_domain();
	}

	/** @covers Redirect_Domain_Approval::_ajax_approve_domain */
	public function test__ajax_approve_domain__rejects_invalid_status(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		\WP_Mock::userFunction( 'check_ajax_referer', [ 'args' => [ 'kcc_approve_domain', 'nonce' ], 'times' => 1 ] );
		\WP_Mock::userFunction( 'wp_send_json_error', [ 'times' => 1, 'return' => static function() {
			throw new \RuntimeException( 'invalid' );
		} ] );
		$old_post = $_POST;
		$_POST = [ 'domain_decision' => 'invalid:example.com' ];
		try {
			$this->expectExceptionMessage( 'invalid' );
			$this->make_approval( null )->_ajax_approve_domain();
		}
		finally {
			$_POST = $old_post;
		}
	}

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
	public function test__approve__single_button_ignores_checked_domains(): void {
		\WP_Mock::userFunction( 'current_user_can' )->andReturn( true );
		\WP_Mock::userFunction( 'check_admin_referer' )->andReturn( true );
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );
		\WP_Mock::userFunction( 'update_option', [ 'args' => [ Options::DOMAIN_RULES_OPTION, [ 'single.example' => 'allowed' ] ], 'times' => 1, 'return' => true ] );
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
		$_POST = [ 'domain_decision' => 'allowed:single.example', 'domains' => [ 'checked.example' ] ];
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
