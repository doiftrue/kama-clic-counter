<?php

namespace KamaClickCounter;

use PHPUnit\Framework\TestCase;

class Helpers__Test extends TestCase {

	/** @covers Helpers::normalize_host */
	public function test__normalize_host(): void {
		$this->assertSame( '192.0.2.1', Helpers::normalize_host( '192.0.2.1' ) );
		$this->assertSame( 'example.com', Helpers::normalize_host( ' EXAMPLE.COM. ' ) );
		$this->assertSame( 'xn--e1afmkfd.xn--p1ai', Helpers::normalize_host( 'пример.рф' ) );
		foreach( [ '*.example.com', 'https://example.com', 'example.com/path', 'example.com:443', 'example..com', '-example.com', 'example-.com', '1', 'localhost', '123.456', '999.1.2.3', 'example.123', '' ] as $host ){
			$this->assertSame( '', Helpers::normalize_host( $host ) );
		}
	}


	/**
	 * @covers Helpers::calc_clicks_per_day()
	 */
	public function test__calc_clicks_per_day() {
		\WP_Mock::userFunction( 'get_option' )->andReturn( 5 );

		$base_link = [
			'link_id'           => '123',
			'attach_id'         => '456',
			'in_post'           => true,
			'link_clicks'       => 42,
			'clicks_in_month'   => 30,
			'clicks_prev_month' => 25,
			'clicks_history'    => '',
			'link_name'         => 'Sample Link',
			'link_title'        => 'Sample Title',
			'link_description'  => 'A description for the sample link.',
			'link_date'         => '2024-06-01',
			'last_click_date'   => '2024-06-10',
			'link_url'          => 'https://example.com',
			'file_size'         => 2048,
			'downloads'         => 5,
		];

		$now = 1760954461; // 2025-10-20 10:01:01
		$per_day_cb = static fn( $data ) => Helpers::calc_clicks_per_day( new Link_Item( (object) ($data + $base_link) ), $now );

		$this->assertEquals( 5,   $per_day_cb( [ 'clicks_in_month' => 100, 'link_date' => '2024-06-01', ] ) );
		$this->assertEquals( 5,   $per_day_cb( [ 'clicks_in_month' => 100, 'link_date' => '2025-09-25', ] ) );
		$this->assertEquals( 50,  $per_day_cb( [ 'clicks_in_month' => 100, 'link_date' => '2025-10-18', ] ) );
		$this->assertEquals( 100, $per_day_cb( [ 'clicks_in_month' => 100, 'link_date' => '2025-10-20', ] ) );
		$this->assertEquals( 100, $per_day_cb( [ 'clicks_in_month' => 100, 'link_date' => '2025-10-19', ] ) );
	}

}
