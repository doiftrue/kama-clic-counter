<?php

namespace KamaClickCounter;

class Download_Shortcode {

	private Options $options;
	private Counter $counter;
	private Plugin $plugin;

	public function __construct(
		Options $options,
		Counter $counter,
		Plugin $plugin
	) {
		$this->options = $options;
		$this->counter = $counter;
		$this->plugin = $plugin;
	}

	public function init(): void {
		add_shortcode( 'download', [ $this, 'download_shortcode' ] );
		add_action( 'wp_head', [ __CLASS__, 'head_tpl_styles' ], 999 );
	}

	public static function head_tpl_styles(): void {
		global $post;
		if( $post && str_contains( $post->post_content, '[download' ) ){
			echo self::get_styles();
		}
	}

	private static function get_styles(): string {
		static $once = 0;
		if( $once++ ){
			return '';
		}

		$styles = container()->get( Options::class )->download_tpl_styles;
		if( ! $styles ){
			return '';
		}

		return sprintf( "\n".'<style id="kama-click-counter-shortcode">%s</style>' . "\n", esc_html( $styles ) );
	}

	public function download_shortcode( $atts = [] ): string {
		global $post;

		$atts = shortcode_atts( [
			'url'   => '',
			'title' => '',
			'desc'  => '',
		], $atts );

		if( ! $atts['url'] ){
			return '[download]';
		}

		$kcc_url = $this->counter->get_kcc_url( $atts['url'], $post->ID, 1 );

		$link = $this->counter->get_link( $kcc_url );
		if( ! $link ){
			$this->counter->do_count( $kcc_url, $count = false ); // don't count this operation
			$link = $this->counter->get_link( $kcc_url );
		}
		if( ! $link ){
			return 'Link not found in DB for [download] shortcode.';
		}

		/**
		 * Allow to override the output of the [download] shortcode.
		 *
		 * If the filter returns a non-empty value, it will be used as the output.
		 *
		 * @param string    $out   The output of the shortcode. Default is empty.
		 * @param Link_Item $link  Reference data from the database.
		 * @param array     $atts  Shortcode attributes.
		 */
		$out = apply_filters( 'kcc_pre_download_shortcode', '', $link, $atts );
		if( $out ){
			return $out;
		}

		$tpl = $this->options->download_tpl;

		$tpl = str_replace( '[link_url]', esc_url( $kcc_url ), $tpl );
		$atts['title'] && ( $tpl = str_replace( '[link_title]',       esc_html( $atts['title'] ), $tpl ) );
		$atts['desc']  && ( $tpl = str_replace( '[link_description]', esc_html( $atts['desc'] ), $tpl ) );

		return self::get_styles() . $this->tpl_replace_shortcodes( $tpl, $link );
	}

	/**
	 * Replaces the shotcodes in the template with real data.
	 *
	 * @param string    $tpl   A template to replace the data in it.
	 * @param Link_Item $link  Reference data from the database.
	 *
	 * @return string The HTML code of the block is the replaced template.
	 */
	public function tpl_replace_shortcodes( string $tpl, Link_Item $link ): string {
		$tpl = strtr( $tpl, [
			'[icon_url]'  => esc_url( Helpers::get_icon_url( $link->link_url ) ),
			'[edit_link]' => $this->edit_link_button( $link->link_id ),
		] );

		if( preg_match( '~\[link_date:([^\]]+)\]~', $tpl, $mm ) ){
			$link_date = apply_filters( 'get_the_date', mysql2date( $mm[1], $link->link_date ) );
			$tpl = str_replace( $mm[0], $link_date, $tpl );
		}

		// change all other shortcodes
		$map = [
			'[link_clicks]'      => (int) $link->link_clicks,                // 48
			'[link_name]'        => esc_html( $link->link_name ),            // "Some name"
			'[link_title]'       => esc_html( $link->link_title ),           // "Some name"
			'[link_description]' => wp_kses_post( $link->link_description ), // "Some description"
			'[link_url]'         => esc_attr( $link->link_url ),             // "//github.com/wp_limit_login/releases/tag/v4.0"
			'[file_size]'        => esc_html( $link->file_size ),            // "0"
			//'[link_id]'          => (int) $link->link_id,                    // 4382
			//'[attach_id]'        => (int) $link->attach_id,                  // 0
			//'[in_post]'          => (int) $link->in_post,                    // 2943
			//'[last_click_date]'  => esc_html( $link->last_click_date ),      // "2025-07-05"
		];

		foreach( $map as $placeholder => $val ){
			$tpl = str_replace( $placeholder, $val, $tpl );
		}

		return $tpl;
	}

	/**
	 * Returns the URL on the edit links in the admin
	 */
	public function edit_link_button( int $link_id, string $edit_text = '' ): string {
		if( ! $this->plugin->manage_access ){
			return '';
		}

		return sprintf( '<a class="kcc-edit-link" href="%s">%s</a>',
			admin_url( 'admin.php?page=' . $this->plugin->slug . "&edit_link=$link_id" ),
			( $edit_text ?: '✎' )
		);
	}

}
