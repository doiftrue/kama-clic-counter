<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter;

/**
 * Reviews destinations from statistics and blocked counter requests.
 */
class Redirect_Domain_Review {

	private Options $options;
	private Redirect_Policy $policy;

	public function __construct(
		Options $options,
		Redirect_Policy $policy
	) {
		$this->options = $options;
		$this->policy = $policy;
	}


	private const CACHE_KEY = 'kcc_domain_review_v2';
	private const QUEUE_OPTION = 'kcc_pending_domains';

	public function init(): void {
		add_action( 'updated_option', [ $this, '_option_updated' ], 10, 1 );
		add_action( 'added_option', [ $this, '_option_updated' ], 10, 1 );
	}

	public function clear_cache(): void {
		delete_transient( self::CACHE_KEY );
	}

	public function _option_updated( string $name ): void {
		if( in_array( $name, [ Options::OPTION_NAME, 'home' ], true ) ){
			$this->clear_cache();
		}
	}

	public function approve( array $domains ): bool {
		$options = $this->options->get_raw_options();
		$options['allowed_redirect_domains'] = array_merge( $this->options->allowed_redirect_domains, $domains );
		$this->options->update_option( $options );
		$this->clear_cache();
		$saved = ( new Options() )->allowed_redirect_domains;
		return ! array_diff( $domains, $saved );
	}

	/** Keep a bounded sample of blocked redirects for domain review. */
	public function queue_domain_for_review( string $url, int $post_id = 0 ): void {
		$policy = $this->policy;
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
		$policy = $this->policy;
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
