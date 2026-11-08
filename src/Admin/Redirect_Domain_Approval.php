<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter\Admin;

use KamaClickCounter\Helpers;
use KamaClickCounter\Plugin;
use KamaClickCounter\Redirect_Domain_Review;
use KamaClickCounter\Redirect_Policy;
use function KamaClickCounter\container;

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
		add_action( 'admin_post_kcc_approve_domain', [ $this, '_approve' ] );
		add_action( 'wp_ajax_kcc_approve_domain', [ $this, '_ajax_approve_domain' ] );
	}

	public function _approve(): void {
		if( ! current_user_can( 'manage_options' ) ){
			wp_die( esc_html__( 'You are not allowed to approve domains.', 'kama-clic-counter' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'kcc_approve_domain' );
		$decision = is_string( $_POST['domain_decision'] ?? null ) ? wp_unslash( $_POST['domain_decision'] ) : '';
		[ $status, $domain ] = array_pad( explode( ':', $decision, 2 ), 2, '' );
		$domain = Helpers::normalize_host( $domain );
		if( ! in_array( $status, [ 'allowed', 'denied' ], true ) || ! $domain ){
			wp_die( esc_html__( 'Invalid domain or status.', 'kama-clic-counter' ), '', [ 'response' => 400 ] );
		}
		if( ! $this->review->set_status( [ $domain ], $status ) ){
			wp_die( esc_html__( 'Failed to update the settings!', 'kama-clic-counter' ), '', [ 'response' => 500 ] );
		}

		$page = max( 1, (int) ( $_POST['domain_page'] ?? 1 ) );
		wp_safe_redirect( $this->admin->admin_page_url( [ 'subpage' => 'domains', 'domain_page' => $page, 'domain_status' => sanitize_key( $_POST['domain_status'] ?? 'pending' ) ] ) );
		exit;
	}

	public function _ajax_approve_domain(): void {
		if( ! current_user_can( 'manage_options' ) ){
			wp_send_json_error( __( 'You are not allowed to approve domains.', 'kama-clic-counter' ), 403 );
		}
		check_ajax_referer( 'kcc_approve_domain', 'nonce' );
		$decision = is_string( $_POST['domain_decision'] ?? null ) ? wp_unslash( $_POST['domain_decision'] ) : '';
		[ $status, $domain ] = array_pad( explode( ':', $decision, 2 ), 2, '' );
		$domain = Helpers::normalize_host( $domain );
		if( ! in_array( $status, [ 'allowed', 'denied' ], true ) || ! $domain ){
			wp_send_json_error( __( 'Invalid domain or status.', 'kama-clic-counter' ), 400 );
		}
		if( ! $this->review->set_status( [ $domain ], $status ) ){
			wp_send_json_error( __( 'Failed to update the settings!', 'kama-clic-counter' ), 500 );
		}
		$_GET['domain_status'] = sanitize_key( $_POST['domain_status'] ?? 'pending' );
		$_GET['domain_page'] = max( 1, (int) ( $_POST['domain_page'] ?? 1 ) );
		$plugin = $this->plugin;
		$admin = $this->admin;
		$review = $this->review;
		$policy = container()->get( Redirect_Policy::class );
		ob_start();
		include $plugin->dir . '/admin/pages/_domains.php';
		wp_send_json_success( [
			'html' => ob_get_clean(),
			'badge' => self::domain_badge( count( $review->pending() ) ),
		] );
	}

	public static function domain_badge( int $count ): string {
		$label = sprintf( _n( '%s domain needs a decision', '%s domains need a decision', $count, 'kama-clic-counter' ), number_format_i18n( $count ) );
		return strtr(
			'<span class="domain_badge_js" title="{label}" aria-label="{label}" {hidden} style="background:#f0c33c;color:#1d2327;border-radius:1em;padding:.1em .5em;margin-left:4px;font-size:80%;font-weight:600;line-height:1.5;vertical-align: text-bottom;">{count}</span>',
			[
				'{label}' => esc_attr( $label ),
				'{hidden}' => $count ? '' : 'hidden',
				'{count}' => esc_html( number_format_i18n( $count ) ),
			]
		);
	}

}
