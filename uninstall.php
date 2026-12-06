<?php
/**
 * Removes all menu styles created by the plugin.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$yem_posts = get_posts(
	array(
		'post_type'      => 'yem_menu',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);

foreach ( $yem_posts as $yem_post_id ) {
	wp_delete_post( $yem_post_id, true );
}
