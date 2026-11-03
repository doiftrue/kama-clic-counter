<?php

namespace KamaClickCounter;

use KamaClickCounter\Admin\Admin;
use KamaClickCounter\Admin\Admin_Page;

defined( 'ABSPATH' ) || exit;

$subpage = $_GET['subpage'] ?? '';
$edit_link_id = (int) ( $_GET['edit_link'] ?? 0 );

$plugin = container()->get( Plugin::class );
$admin = container()->get( Admin::class );
$options = container()->get( Options::class );
?>
<style id="kcc-admin-page-css">
	<?= file_get_contents( "$plugin->dir/admin/page.css" ) ?>
</style>

<div class="wrap">
	<?php
	$msg = container()->get( Admin_Page::class )->msg;
	if( $msg ){
		$is_error = preg_match( '~error~i', $msg );
		echo '<div id="message" class="' . ( $is_error ? 'error' : 'updated' ) . '"><p>' . $msg . '</p></div>';
	}

	require "$plugin->dir/admin/pages/_admin-menu.php";

	if( 'settings' === $subpage && $plugin->admin_access ){
		require "$plugin->dir/admin/pages/_options.php";
	}
	elseif( 'domains' === $subpage && $plugin->admin_access ){
		$review = container()->get( Redirect_Domain_Review::class );
		$policy = container()->get( Redirect_Policy::class );
		require "$plugin->dir/admin/pages/_domains.php";
	}
	elseif( $edit_link_id ){
		require "$plugin->dir/admin/pages/_edit-link.php";
	}
	else {
		require "$plugin->dir/admin/pages/_table.php";
	}
	?>
</div><!-- wrap -->
