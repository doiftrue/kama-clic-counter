<?php

namespace KCCIntegrationTests;

use KamaClickCounter\KCCTestCase;
use KamaClickCounter\Container;
use KamaClickCounter\Plugin;
use KamaClickCounter\Options;
use KamaClickCounter\Counter;
use function KamaClickCounter\container;
use function KamaClickCounter\plugin;

class Plugin_Bootstrap__Test extends KCCTestCase {

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 * @coversNothing
	 */
	public function test__bootstrap__shares_container_services(): void {
		$GLOBALS['wpdb'] = (object) [ 'tables' => [], 'prefix' => 'wp_' ];
		\WP_Mock::userFunction( 'plugin_basename' )->andReturn( 'kama-clic-counter/kama_click_counter.php' );
		\WP_Mock::userFunction( 'plugins_url' )->andReturn( 'http://example.test/plugin' );
		\WP_Mock::userFunction( 'register_activation_hook' );
		\WP_Mock::userFunction( 'add_action' );
		\WP_Mock::userFunction( 'get_option' )->andReturn( [] );

		require THIS_PLUG_DIR . '/kama_click_counter.php';

		$this->assertSame( container(), container()->get( Container::class ) );
		$this->assertSame( container()->get( Plugin::class ), plugin() );
		$this->assertSame( container()->get( Options::class ), container()->get( Options::class ) );
		$this->assertInstanceOf( Counter::class, container()->get( Counter::class ) );
		$this->assertInstanceOf( \KamaClickCounter\Admin\Admin::class, container()->get( \KamaClickCounter\Admin\Admin::class ) );
		$this->assertInstanceOf( \KamaClickCounter\Admin\Redirect_Domain_Approval::class, container()->get( \KamaClickCounter\Admin\Redirect_Domain_Approval::class ) );
		$this->assertInstanceOf( \KamaClickCounter\Content_Replacer::class, container()->get( \KamaClickCounter\Content_Replacer::class ) );
		$this->assertInstanceOf( \KamaClickCounter\Download_Shortcode::class, container()->get( \KamaClickCounter\Download_Shortcode::class ) );

		$replacement = new Container();
		$this->assertSame( $replacement, container( $replacement ) );
		$this->assertSame( $replacement, container() );
	}

}
