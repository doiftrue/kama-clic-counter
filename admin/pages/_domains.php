<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;

/**
 * @var Plugin $plugin
 * @var Admin $admin
 * @var Options $options
 * @var Redirect_Domain_Review $review
 */

defined( 'ABSPATH' ) || exit;

$pending_domains = $review->pending();
$domain_pages = (int) ceil( count( $pending_domains ) / 50 );
$domain_page = min( max( 1, (int) ( $_GET['domain_page'] ?? 1 ) ), max( 1, $domain_pages ) );
$pending_domains = array_slice( $pending_domains, ( $domain_page - 1 ) * 50, 50, true );
?>
<div class="kcc_block kcc-domains" id="kcc-domains">
	<h2><?php esc_html_e( 'External destinations to review', 'kama-clic-counter' ); ?></h2>
	<p><?php esc_html_e( 'Review domains before allowing redirects. Approval permits every path on a domain. Up to three usage examples are shown.', 'kama-clic-counter' ); ?></p>
	<p><?php esc_html_e( 'Found in existing click statistics and blocked counter requests. Ordinary URLs in content are not scanned. New domains appear after a redirect through the counter is attempted. Correct or remove unwanted links at their source; deleting a statistics entry does not remove a link from content.', 'kama-clic-counter' ); ?></p>
	<?php
	if( ! $pending_domains ) {
		?><p><?php esc_html_e( 'No unapproved external destinations found.', 'kama-clic-counter' ); ?></p><?php
	}

	if( $domain_pages > 1 ) {
		echo wp_kses_post( paginate_links( [
			'base' => add_query_arg( 'domain_page', '%#%', $admin->admin_page_url( [ 'subpage' => 'domains' ] ) ),
			'current' => $domain_page,
			'total' => $domain_pages,
		] ) );
	}

	if( $pending_domains ){ ?>
		<form id="kcc-domain-form" class="domain_form_js" method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ) ?>">
			<?php wp_nonce_field( 'kcc_approve_domain' ); ?>
			<input type="hidden" name="action" value="kcc_approve_domain">
			<input type="hidden" name="domain_page" value="<?= esc_attr( $domain_page ) ?>">

			<table class="widefat striped kcc-domain-table">
				<thead><tr>
					<td class="check-column"><input class="select_domains_js" type="checkbox" aria-label="<?= esc_attr__( 'Select all domains on this page', 'kama-clic-counter' ) ?>"></td>
					<th scope="col"><?php esc_html_e( 'Action', 'kama-clic-counter' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Domain', 'kama-clic-counter' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Used in', 'kama-clic-counter' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach( $pending_domains as $domain => $sources ) { ?>
				<tr>
					<th class="check-column" scope="row"><input class="domain_checkbox_js" type="checkbox" name="domains[]" value="<?= esc_attr( $domain ) ?>" aria-label="<?= esc_attr( sprintf( __( 'Select %s', 'kama-clic-counter' ), $domain ) ) ?>"></th>
					<td>
						<button class="button button-small allow_domain_js" type="submit" name="domain" value="<?= esc_attr( $domain ) ?>"><?php esc_html_e( 'Allow', 'kama-clic-counter' ); ?></button>
					</td>
					<td><code><?= esc_html( $domain ) ?></code></td>
					<td>
					<ul>
					<?php foreach( $sources as $source ) {
						$edit_url = ! empty( $source['post_id'] ) ? get_edit_post_link( $source['post_id'] ) : '';
						if( ! empty( $source['link_id'] ) ){
							$edit_url = $admin->admin_page_url( [ 'edit_link' => $source['link_id'] ] );
						}
						?>
						<li>
							<?php if( $edit_url ) { ?>
								<a href="<?= esc_url( $edit_url ) ?>" target="_blank" rel="noopener"><?= esc_html( $source['label'] ) ?></a>
							<?php } else { ?>
								<?= esc_html( $source['label'] ) ?>
							<?php } ?>
							<code class="kcc-domain-url"><?= esc_html( $source['url'] ) ?></code>
						</li>
					<?php } ?>
					</ul>
					</td>
				</tr>
				<?php } ?>
				</tbody>
			</table>
		</form>

		<p><button class="button" name="bulk_approve" value="1" type="submit" form="kcc-domain-form"><?php esc_html_e( 'Allow selected domains', 'kama-clic-counter' ); ?></button></p>

		<script id="kcc-admin-domains"><?= file_get_contents( $plugin->dir . '/assets/admin-domains.js' ) ?></script>
	<?php } ?>

	<div class="kcc-domain-editor">
		<h2><?php esc_html_e( 'Allowed redirect domains', 'kama-clic-counter' ); ?></h2>
		<form method="post" action="">
			<?php wp_nonce_field( 'save_options' ); ?>
			<label class="screen-reader-text" for="kcc-allowed-domains"><?php esc_html_e( 'Allowed redirect domains', 'kama-clic-counter' ); ?></label>
			<textarea id="kcc-allowed-domains" name="allowed_redirect_domains" rows="6" class="large-text allowed_domains_js" placeholder="example.com"><?= esc_textarea( implode( "\n", $options->allowed_redirect_domains ) ) ?></textarea>

			<p class="description">
				<?php esc_html_e( 'One external domain per line, without scheme, path or port. Subdomains need separate approval. The configured site domain is always allowed. Unapproved destinations show a warning with a manual link; clicks are still counted. Only HTTP and HTTPS are allowed. Approval applies to the domain regardless of port.', 'kama-clic-counter' ); ?>
			</p>
			<p class="description">
				<?php esc_html_e( 'Approval permits every path on a domain. Review shorteners, shared hosting and sites that can redirect visitors elsewhere carefully. Existing domains are never approved automatically.', 'kama-clic-counter' ); ?>
			</p>

			<?php submit_button( __( 'Save changes', 'kama-clic-counter' ), 'primary', 'save_options' ); ?>
		</form>
	</div>
</div>
