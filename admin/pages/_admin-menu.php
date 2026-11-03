<?php
namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;

/**
 * @var Plugin $plugin
 * @var Admin $admin
 */

defined( 'ABSPATH' ) || exit;

$subpage = sanitize_text_field( $_GET['subpage'] ?? '' );
$edit_link = sanitize_text_field( $_GET['edit_link'] ?? '' );

$edit_link = $edit_link
	? '<a class="nav-tab nav-tab-active" href="#">' . __( 'Link editing', 'kama-clic-counter' ) . '</a>'
	: '';

$settings_link = sprintf( '<a class="nav-tab %s" href="%s">%s</a>',
	( $subpage === 'settings' ) ? 'nav-tab-active' : '',
	$admin->admin_page_url( 'settings' ),
	__( 'Settings', 'kama-clic-counter' )
);

?>
<h1 class="nav-tab-wrapper demenu">
	Kama Click Counter
	<small><code>v<?= $plugin->ver ?></code></small>
	<br><br>

	<a class="nav-tab <?= ( ( ! $subpage && ! $edit_link ) ? 'nav-tab-active' : '' ) ?>" href="<?= $admin->admin_page_url() ?>">
		<?= __( 'List', 'kama-clic-counter' ) ?>
	</a>

	<?= $plugin->admin_access ? $settings_link : '' ?>

	<?php if( $plugin->admin_access ){ ?>
		<a
			class="nav-tab <?= $subpage === 'domains' ? 'nav-tab-active' : '' ?>"
			href="<?= esc_url( $admin->admin_page_url( [ 'subpage' => 'domains' ] ) ) ?>"
		><?= esc_html__( 'Domains', 'kama-clic-counter' ) ?></a>
	<?php } ?>

	<?= $edit_link ?>
</h1>
<?php
