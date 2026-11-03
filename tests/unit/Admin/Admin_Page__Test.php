<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin_Page;

class Admin_Page__Test extends KCCTestCase {

	/** @covers Admin_Page::_add_options_page */
	public function test__add_options_page__clears_cache_only_for_domains_page(): void {
		$plugin = ( new \ReflectionClass( Plugin::class ) )->newInstanceWithoutConstructor();
		$plugin->manage_access = true;
		$plugin->admin_access = true;
		$review = $this->createMock( Redirect_Domain_Review::class );
		$review->expects( $this->once() )->method( 'clear_cache' );
		$review->method( 'pending' )->willReturn( [] );
		\WP_Mock::userFunction( 'add_options_page' )->andReturn( 'kcc-page' );
		$page = new Admin_Page( $plugin, $this->createMock( Options::class ), $review );
		$old_get = $_GET;
		try {
			$_GET = [ 'page' => $plugin->slug, 'subpage' => 'domains' ];
			$page->_add_options_page();
			$_GET = [ 'page' => $plugin->slug, 'subpage' => 'settings' ];
			$page->_add_options_page();
			$_GET = [ 'page' => 'another-plugin', 'subpage' => 'domains' ];
			$page->_add_options_page();
		}
		finally {
			$_GET = $old_get;
		}
	}
}
