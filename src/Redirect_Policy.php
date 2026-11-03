<?php

namespace KamaClickCounter;

class Redirect_Policy {

	private Options $options;

	public function __construct( Options $options ) {
		$this->options = $options;
	}

	public function is_url_allowed( string $url ): bool {
		$domain = $this->get_url_domain( $url );

		return $domain && $this->domain_status( $domain ) === 'allowed';
	}

	public function domain_status( string $domain ): string {
		if( $domain === Helpers::get_home_domain() ){
			return 'allowed';
		}

		return $this->options->redirect_domain_rules[ $domain ] ?? 'pending';
	}

	public function domain_needs_review( string $domain ): bool {
		return $this->domain_status( $domain ) === 'pending';
	}

	/** Returns a valid HTTP(S) destination regardless of domain approval. */
	public function normalize_dest_url( string $url ): string {
		$url = $this->absolute_url( $url );

		return $this->get_url_domain( $url ) ? $url : '';
	}

	/** Returns the normalized domain of a valid HTTP(S) URL, or an empty string. */
	public function get_url_domain( string $url ): string {
		$url = $this->absolute_url( $url );
		$parts = wp_parse_url( $url );

		if(
			! $parts
			|| empty( $parts['host'] )
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
			|| ! in_array( $parts['scheme'] ?? '', [ 'http', 'https' ], true )
		){
			return '';
		}

		return Helpers::normalize_host( $parts['host'] );
	}

	public function absolute_url( string $url ): string {
		if( preg_match( '/[\x00-\x20\x7f\\\\]/', $url ) ){
			return '';
		}

		$home = wp_parse_url( home_url() );
		if( strpos( $url, '//' ) === 0 ){
			return $home['scheme'] . ':' . $url;
		}

		if( strpos( $url, '/' ) === 0 ){
			return $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $url;
		}

		return $url;
	}

}
