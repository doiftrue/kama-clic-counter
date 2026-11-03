<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter\Admin;

use KamaClickCounter\Helpers;
use KamaClickCounter\Plugin;
use KamaClickCounter\Redirect_Domain_Review;

class Redirect_Domain_Approval {

	private Plugin $plugin;
	private Admin $admin;
	private Redirect_Domain_Review $review;

	public function __construct(
		Plugin $plugin,
		Admin $admin,
		Redirect_Domain_Review $review
	) {
		$this->plugin = $plugin;
		$this->admin = $admin;
		$this->review = $review;
	}


	public function init(): void {
		add_action( 'admin_notices', [ $this, '_notice' ] );
		add_action( 'admin_post_kcc_approve_domain', [ $this, '_approve' ] );
		add_action( 'wp_ajax_kcc_approve_domain', [ $this, '_ajax_approve_domain' ] );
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
			$this->review->approve( $approved );
		}

		$page = max( 1, (int) ( $_POST['domain_page'] ?? 1 ) );
		wp_safe_redirect( $this->admin->admin_page_url( [ 'subpage' => 'domains', 'domain_page' => $page ] ) );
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
		if( ! $this->review->approve( [ $domain ] ) ){
			wp_send_json_error( __( 'Failed to update the settings!', 'kama-clic-counter' ), 500 );
		}
		wp_send_json_success( [ 'domain' => $domain ] );
	}

	public function _notice(): void {
		if(
			( ( $_GET['page'] ?? '' ) === $this->plugin->slug && ( $_GET['subpage'] ?? '' ) === 'domains' )
			||
			! current_user_can( 'manage_options' ) || ! $this->review->pending()
		){
			return;
		}

		printf( '<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Kama Click Counter: some external link destinations are blocked until you approve their domains.', 'kama-clic-counter' ),
			esc_url( $this->admin->admin_page_url( [ 'subpage' => 'domains' ] ) ),
			esc_html__( 'Review domains', 'kama-clic-counter' )
		);
	}

}
