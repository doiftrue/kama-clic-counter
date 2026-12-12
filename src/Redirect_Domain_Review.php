<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter;

/**
 * Reviews destinations from click statistics and saved decisions.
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


	private const CACHE_KEY = 'kcc_domain_review_v7';

	public function init(): void {
		add_action( 'updated_option', [ $this, '_option_updated' ], 10, 1 );
		add_action( 'added_option', [ $this, '_option_updated' ], 10, 1 );
	}

	public function clear_cache(): void {
		delete_transient( self::CACHE_KEY );
	}

	public function _option_updated( string $name ): void {
		if( $name === 'home' ){
			$this->clear_cache();
		}
	}

	public function approve( array $domains ): bool {
		return $this->set_status( $domains, 'allowed' );
	}

	public function set_status( array $domains, string $status ): bool {
		$decisions = $this->options->redirect_domain_rules;
		foreach( $domains as $domain ){
			$decisions[ $domain ] = $status;
		}
		$this->options->update_option( [ 'redirect_domain_rules' => $decisions ] );
		$policy = new Redirect_Policy( new Options() );
		foreach( $domains as $domain ){
			if( $policy->domain_status( $domain ) !== $status ){
				return false;
			}
		}
		return true;
	}

	/** Domains still awaiting a decision. */
	public function pending(): array {
		return array_filter( $this->all(), fn( $sources, $domain ) => $this->policy->domain_needs_review( $domain ), ARRAY_FILTER_USE_BOTH );
	}

	/** All known external domains with up to three usage examples each. */
	public function all(): array {
		$domains = $this->link_domains();
		foreach( array_keys( $this->options->redirect_domain_rules ) as $domain ){
			if( $domain !== Helpers::get_home_domain() ){
				$domains[ $domain ] = $domains[ $domain ] ?? [];
			}
		}
		ksort( $domains );

		return $domains;
	}

	private function link_domains(): array {
		global $wpdb;

		$cached = get_transient( self::CACHE_KEY );
		if( is_array( $cached ) ){
			return $cached;
		}

		$pending = [];
		$last_id = 0;
		do {
			$links = $wpdb->get_results( $wpdb->prepare(
				"SELECT link_id, link_url, in_post FROM $wpdb->kcc_clicks WHERE link_id > %d ORDER BY link_id LIMIT 200", $last_id
			) );

			foreach( $links as $link ){
				$last_id = (int) $link->link_id;
				$url = html_entity_decode( $link->link_url, ENT_QUOTES, 'UTF-8' );
				$host = $this->policy->get_url_domain( $url );
				if( ! $host || $host === Helpers::get_home_domain() || count( $pending[ $host ] ?? [] ) >= 3 ){
					continue;
				}

				$source = [
					'url'     => $this->policy->absolute_url( $url ),
					'link_id' => $last_id,
					'post_id' => (int) $link->in_post,
				];
				foreach( $pending[ $host ] ?? [] as $existing ){
					if( $existing['url'] === $source['url'] && $existing['post_id'] === $source['post_id'] ){
						continue 2;
					}
				}
				$pending[ $host ][] = $source;
			}
		} while( count( $links ) === 200 );

		set_transient( self::CACHE_KEY, $pending, DAY_IN_SECONDS );

		return $pending;
	}

}
