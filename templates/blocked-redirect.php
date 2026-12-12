<?php /** @noinspection ForgottenDebugOutputInspection */

namespace KamaClickCounter;

/**
 * Blocked redirect warning.
 *
 * @var string $dest_url Validated HTTP(S) destination URL.
 */

?>
<style>
	body#error-page {
		display: grid;
		align-items: center;
		box-sizing: border-box;
		min-height: 100vh;
		min-height: 100dvh;
		margin: 0 auto;
		background: transparent;
		border: 0;
		box-shadow: none;

		.wp-die-message { margin: 0; }
	}

	.kcc-redirect {
		padding: 1em 0;
		font-size: 120%;
		text-align: center;
		line-height: 1.6;

		.kcc-redirect__url {
			margin-bottom: 0.6em;
			font-size: 2em;
			font-weight: 600;
			line-height: 1.35;
			overflow-wrap: anywhere;

			.kcc-redirect__link {
				display: inline-flex;
				align-items: center;
				justify-content: center;
				gap: 0.3em;
				max-width: 100%;
				text-decoration: underline;
				text-decoration-thickness: 0.06em;
				text-underline-offset: 0.15em;

				&:focus-visible {
					outline: 0.06em solid currentColor;
					outline-offset: 0.1em;
				}

				&:is(:hover, :focus-visible) .kcc-redirect__arrow {
					background: color-mix(in srgb, currentColor 18%, transparent);
				}
			}
		}

		.kcc-redirect__arrow {
			width: 1em;
			height: 1em;
			flex-shrink: 0;
			border-radius: 50%;
			background: color-mix(in srgb, currentColor 9%, transparent);
		}
	}
</style>

<div class="kcc-redirect">
	<div class="kcc-redirect__url" dir="ltr">
		<a href="<?= esc_url( $dest_url ) ?>" class="kcc-redirect__link" rel="nofollow noreferrer">
			<span><?= esc_html( $dest_url ) ?></span>
			<svg class="kcc-redirect__arrow" viewBox="0 0 24 24" aria-hidden="true">
				<path d="M7 17 17 7M7 7h10v10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
			</svg>
		</a>
	</div>
	<strong><?= esc_html__( 'If you trust this link, open it manually.', 'kama-clic-counter' ) ?></strong><br>
	<?= esc_html__( 'This site blocks automatic redirects to this address so you can check the link before continuing.', 'kama-clic-counter' ) ?>
</div>
