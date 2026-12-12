<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;

/**
 * @var Plugin $plugin
 * @var Admin $admin
 * @var Options $options
 * @var Redirect_Domain_Review $review
 * @var Redirect_Policy $policy
 */

defined( 'ABSPATH' ) || exit;

$statuses = [
	'all' => __( 'All', 'kama-clic-counter' ),
	'pending' => __( 'Undecided', 'kama-clic-counter' ),
	'allowed' => __( 'Allowed', 'kama-clic-counter' ),
	'denied' => __( 'Denied', 'kama-clic-counter' ),
];
$filter = sanitize_key( $_GET['domain_status'] ?? 'pending' );
isset( $statuses[ $filter ] ) || $filter = 'pending';
$all_domains = $review->all();
$pending_domains = array_filter( $all_domains, fn( $sources, $domain ) => $filter === 'all' || $policy->domain_status( $domain ) === $filter, ARRAY_FILTER_USE_BOTH );
$domain_pages = (int) ceil( count( $pending_domains ) / 50 );
$domain_page = min( max( 1, (int) ( $_GET['domain_page'] ?? 1 ) ), max( 1, $domain_pages ) );
$pending_domains = array_slice( $pending_domains, ( $domain_page - 1 ) * 50, 50, true );
?>

<script id="kcc-admin-domains-js"><?= file_get_contents( $plugin->dir . '/admin/domains.js' ) ?></script>

<div class="kcc_block kcc-domains" id="kcc-domains">
	<h3><?php esc_html_e( 'External link domains and their automatic redirect status.', 'kama-clic-counter' ); ?></h3>
	<ul class="kcc-domain-status-list">
		<li><strong><?php esc_html_e( 'Allowed', 'kama-clic-counter' ); ?></strong> — <?php esc_html_e( 'Visitors go straight to the destination when they click.', 'kama-clic-counter' ); ?></li>
		<li><strong><?php esc_html_e( 'Denied', 'kama-clic-counter' ); ?></strong> — <?php esc_html_e( 'Visitors see a warning message and can follow the link manually.', 'kama-clic-counter' ); ?></li>
		<li><strong><?php esc_html_e( 'Undecided', 'kama-clic-counter' ); ?></strong> — <?php esc_html_e( 'Choose whether to allow or deny automatic redirects. Until then, visitors see the same warning as for denied domains.', 'kama-clic-counter' ); ?></li>
	</ul>
	<details>
		<summary><?php esc_html_e( 'Details', 'kama-clic-counter' ); ?></summary>
		<p><strong><?php esc_html_e( 'Security:', 'kama-clic-counter' ); ?></strong> <?php esc_html_e( 'Domain approval helps protect visitors from misleading links. Without it, someone could create a counter link that starts with your site address but sends visitors to any other website, including a fake login page or a harmful site. They could share that link elsewhere without adding it to your content. Visitors might trust it because they recognize your domain, then be taken to the other site automatically.', 'kama-clic-counter' ); ?></p>
		<p><?php esc_html_e( 'These settings let you choose which domains visitors can be sent to automatically. For denied or unreviewed domains, visitors see a warning and can decide whether to follow the link themselves.', 'kama-clic-counter' ); ?></p>
	</details>
	<div class="domain_results_js">
	<nav class="subsubsub" aria-label="<?= esc_attr__( 'Domain status', 'kama-clic-counter' ) ?>">
		<?php foreach( $statuses as $state => $label ){
			$count = count( array_filter( $all_domains, fn( $sources, $domain ) => $state === 'all' || $policy->domain_status( $domain ) === $state, ARRAY_FILTER_USE_BOTH ) );
			?>
			<a class="<?= $filter === $state ? 'current' : '' ?>" href="<?= esc_url( $admin->admin_page_url( [ 'subpage' => 'domains', 'domain_status' => $state ] ) ) ?>" <?= $filter === $state ? 'aria-current="page"' : '' ?>><?= esc_html( $label . ' (' . $count . ')' ) ?></a>
		<?php } ?>
	</nav>
	<div class="clear"></div>
	<?php
	if( ! $pending_domains ) {
		?><p><?php esc_html_e( 'No domains found for this filter.', 'kama-clic-counter' ); ?></p><?php
	}

	if( $domain_pages > 1 ) {
		echo wp_kses_post( paginate_links( [
			'base' => add_query_arg( 'domain_page', '%#%', $admin->admin_page_url( [ 'subpage' => 'domains', 'domain_status' => $filter ] ) ),
			'current' => $domain_page,
			'total' => $domain_pages,
		] ) );
	}

	if( $pending_domains ){ ?>
		<form class="domain_form_js" method="post" action="<?= esc_url( admin_url( 'admin-post.php' ) ) ?>" data-error="<?= esc_attr__( 'Failed to update the domain. Please try again.', 'kama-clic-counter' ) ?>">
			<?php wp_nonce_field( 'kcc_approve_domain' ); ?>
			<input type="hidden" name="domain_status" value="<?= esc_attr( $filter ) ?>">
			<input type="hidden" name="action" value="kcc_approve_domain">
			<input type="hidden" name="domain_page" value="<?= esc_attr( $domain_page ) ?>">

			<table class="widefat striped kcc-domain-table">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Status', 'kama-clic-counter' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Domain', 'kama-clic-counter' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Action', 'kama-clic-counter' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Used in', 'kama-clic-counter' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach( $pending_domains as $domain => $sources ) { ?>
				<tr>
					<td><span class="kcc-domain-status kcc-domain-status--<?= esc_attr( $policy->domain_status( $domain ) ) ?>"><?= esc_html( $statuses[ $policy->domain_status( $domain ) ] ) ?></span></td>
					<td><code><?= esc_html( $domain ) ?></code></td>
					<td>
						<?php foreach( [ 'allowed' => __( 'Allow', 'kama-clic-counter' ), 'denied' => __( 'Deny', 'kama-clic-counter' ) ] as $state => $label ){
							if( $policy->domain_status( $domain ) === $state ){
								continue;
							}
							?>
							<button class="button button-small" type="submit" name="domain_decision" value="<?= esc_attr( $state . ':' . $domain ) ?>"><?= esc_html( $label ) ?></button>
						<?php } ?>
					</td>
					<td>
					<?php if( ! $sources ){ ?>
						<?= esc_html__( 'No recorded links', 'kama-clic-counter' ) ?>
					<?php } ?>
					<ul class="kcc-domain-sources">
					<?php foreach( $sources as $source ) {
						$edit_url = $admin->admin_page_url( [ 'edit_link' => $source['link_id'] ] );
						$in_post = $options->in_post && $source['post_id'] ? get_post( $source['post_id'] ) : null;
						?>
						<li>
							<a class="kcc-domain-url" href="<?= esc_url( $source['url'] ) ?>" target="_blank" rel="noopener noreferrer"><?= esc_html( $source['url'] ) ?></a>
							<div class="kcc-domain-meta">
								<a href="<?= esc_url( $edit_url ) ?>" target="_blank" rel="noopener">#<?= (int) $source['link_id'] ?></a> ·
								<?php if( $in_post ){ ?>
									<?= esc_html__( 'from post', 'kama-clic-counter' ) ?>
									<a href="<?= esc_url( get_permalink( $in_post ) ) ?>" target="_blank" rel="noopener"><?= esc_html( $in_post->post_title ?: '#' . $in_post->ID ) ?></a>
								<?php } elseif( ! $options->in_post ){ ?>
									<?= esc_html__( 'Clicks counted sitewide', 'kama-clic-counter' ) ?>
								<?php } elseif( $source['post_id'] ){ ?>
									<?= esc_html__( 'Post not found', 'kama-clic-counter' ) ?>
								<?php } else { ?>
									<?= esc_html__( 'No post recorded', 'kama-clic-counter' ) ?>
								<?php } ?>
							</div>
						</li>
					<?php } ?>
					</ul>
					</td>
				</tr>
				<?php } ?>
				</tbody>
			</table>
		</form>

	<?php } ?>
	</div>

</div>
