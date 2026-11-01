<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter;

/**
 * Blocked redirect warning.
 *
 * @var string $dest_url Validated HTTP(S) destination URL.
 */

?>
<style>
	.kcc-blocked-redirect { line-height: 1.6; }
	.kcc-blocked-redirect__url {
		margin-top: 1.5em; overflow-wrap: anywhere;

		a { color: #2271b1; text-decoration: underline; }
		a:hover { color: #135e96; }
		a:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
	}
</style>

<div class="kcc-blocked-redirect">
	<h2><?= esc_html__( 'Automatic redirect blocked', 'kama-clic-counter' ) ?></h2>
	<p><?= esc_html__( 'If you trust this link, open it manually:', 'kama-clic-counter' ) ?></p>
	<p class="kcc-blocked-redirect__url">
		<a href="<?= esc_url( $dest_url ) ?>" rel="nofollow noreferrer"><?= esc_html( $dest_url ) ?></a>
	</p>
</div>
