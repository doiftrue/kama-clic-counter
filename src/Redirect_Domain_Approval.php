<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter;

/**
 * Reviews destinations from statistics and blocked counter requests.
 */
class Redirect_Domain_Approval {

	private const CACHE_KEY = 'kcc_domain_review_v2';
	private const QUEUE_OPTION = 'kcc_pending_domains';

	public function init(): void {
		add_action( 'updated_option', [ $this, '_option_updated' ], 10, 1 );
		add_action( 'added_option', [ $this, '_option_updated' ], 10, 1 );
		add_action( 'admin_notices', [ $this, '_notice' ] );
		add_action( 'admin_post_kcc_approve_domain', [ $this, '_approve' ] );
		add_action( 'wp_ajax_kcc_approve_domain', [ $this, '_ajax_approve_domain' ] );
	}

	public function clear_cache(): void {
		delete_transient( self::CACHE_KEY );
	}

	public function _option_updated( string $name ): void {
		if( in_array( $name, [ Options::OPTION_NAME, 'home' ], true ) ){
			$this->clear_cache();
		}
	}

	public function _approve(): void {
		if( ! current_user_can( 'manage_options' ) ){
			wp_die( esc_html__( 'You are not allowed to approve domains.', 'kama-clic-counter' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'kcc_approve_domain' );
		$domains = isset( $_POST['bulk_approve'] ) ? ( $_POST['domains'] ?? [] ) : [ $_POST['domain'] ?? '' ];
		if( ! is_array( $domains ) ){
			wp_die( esc_html__( 'Invalid domain.', 'kama-clic-counter' ), '', [ 'response' => 400 ] );
		}

		$approved = [];
		foreach( $domains as $domain ){
			$domain = is_string( $domain ) ? Helpers::normalize_host( wp_unslash( $domain ) ) : '';
			if( ! $domain ){
				wp_die( esc_html__( 'Invalid domain.', 'kama-clic-counter' ), '', [ 'response' => 400 ] );
			}
			$approved[] = $domain;
		}

		if( $approved ){
			$this->save_domains( $approved );
		}

		$page = max( 1, (int) ( $_POST['domain_page'] ?? 1 ) );
		wp_safe_redirect( plugin()->admin->admin_page_url( [ 'subpage' => 'domains', 'domain_page' => $page ] ) );
		exit;
	}

	public function _ajax_approve_domain(): void {
		if( ! current_user_can( 'manage_options' ) ){
			wp_send_json_error( __( 'You are not allowed to approve domains.', 'kama-clic-counter' ), 403 );
		}
		check_ajax_referer( 'kcc_approve_domain', 'nonce' );
		$domain = is_string( $_POST['domain'] ?? null ) ? Helpers::normalize_host( wp_unslash( $_POST['domain'] ) ) : '';
		if( ! $domain ){
			wp_send_json_error( __( 'Invalid domain.', 'kama-clic-counter' ), 400 );
		}
		if( ! $this->save_domains( [ $domain ] ) ){
			wp_send_json_error( __( 'Failed to update the settings!', 'kama-clic-counter' ), 500 );
		}
		wp_send_json_success( [ 'domain' => $domain ] );
	}

	private function save_domains( array $domains ): bool {
		$options = plugin()->opt->get_raw_options();
		$options['allowed_redirect_domains'] = array_merge( plugin()->opt->allowed_redirect_domains, $domains );
		plugin()->opt->update_option( $options );
		$this->clear_cache();
		$saved = ( new Options() )->allowed_redirect_domains;
		return ! array_diff( $domains, $saved );
	}

	public function _notice(): void {
		if(
			( ( $_GET['page'] ?? '' ) === plugin()->slug && ( $_GET['subpage'] ?? '' ) === 'domains' )
			||
			! current_user_can( 'manage_options' ) || ! $this->pending()
		){
			return;
		}

		printf( '<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Kama Click Counter: some external link destinations are blocked until you approve their domains.', 'kama-clic-counter' ),
			esc_url( plugin()->admin->admin_page_url( [ 'subpage' => 'domains' ] ) ),
			esc_html__( 'Review domains', 'kama-clic-counter' )
		);
	}

	/** Keep a bounded sample of blocked redirects for domain review. */
	public function queue_domain_for_review( string $url, int $post_id = 0 ): void {
		$policy = new Redirect_Policy( plugin()->opt );
		$url = $policy->absolute_url( $url );
		$host = $policy->get_url_domain( $url );

		if( ! $host || ! $policy->domain_needs_review( $host ) ){
			return;
		}

		$queue = get_option( self::QUEUE_OPTION, [] );

		// Drop approved domains so they no longer occupy queue slots.
		foreach( $queue as $domain => $sources ){
			if( ! $policy->domain_needs_review( $domain ) ){
				unset( $queue[ $domain ] );
			}
		}

		if( ( ! isset( $queue[ $host ] ) && count( $queue ) >= 200 )
			|| count( $queue[ $host ] ?? [] ) >= 3
			|| in_array( $url, array_column( $queue[ $host ] ?? [], 'url' ), true ) ){
			return;
		}

		$queue[ $host ] = $queue[ $host ] ?? [];
		if( strlen( $url ) <= 2048 ){
			$queue[ $host ][] = [
				'url' => $url,
				'post_id' => $post_id,
				'label' => $post_id ? '#' . $post_id : __( 'Blocked counter request', 'kama-clic-counter' ),
			];
		}

		update_option( self::QUEUE_OPTION, $queue, false );
		$this->clear_cache();
	}

	/** Group unknown domains with a bounded sample of their sources. */
	public function pending(): array {
		global $wpdb;

		$cached = get_transient( self::CACHE_KEY );
		if( is_array( $cached ) ){
			return $cached;
		}

		$pending = [];
		$policy = new Redirect_Policy( plugin()->opt );
		$collect = function( string $url, array $source ) use ( & $pending, $policy ): void {
			$url = html_entity_decode( $url, ENT_QUOTES, 'UTF-8' );
			$host = $policy->get_url_domain( $url );
			if( ! $host || ! $policy->domain_needs_review( $host ) ){
				return;
			}

			if(
				! in_array( $url, array_column( $pending[ $host ] ?? [], 'url' ), true )
				&&
				count( $pending[ $host ] ?? [] ) < 3
			){
				$pending[ $host ][] = [ 'url' => $url ] + $source;
			}
		};

		$last_id = 0;
		do {
			$links = $wpdb->get_results( $wpdb->prepare(
				"SELECT link_id, link_url FROM $wpdb->kcc_clicks WHERE link_id > %d ORDER BY link_id LIMIT 200", $last_id
			) );
			foreach( $links as $link ){
				$last_id = (int) $link->link_id;
				$collect( $link->link_url, [ 'label' => '#' . $link->link_id, 'link_id' => $link->link_id ] );
			}
		} while( count( $links ) === 200 );

		foreach( get_option( self::QUEUE_OPTION, [] ) as $host => $sources ){
			if( ! $policy->domain_needs_review( $host ) ){
				continue;
			}
			$pending[ $host ] = $pending[ $host ] ?? [];
			foreach( $sources as $source ){
				$collect( $source['url'], $source );
			}
		}

		ksort( $pending );
		set_transient( self::CACHE_KEY, $pending, 5 * MINUTE_IN_SECONDS );

		return $pending;
	}

}
