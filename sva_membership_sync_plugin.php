<?php
/**
 * Plugin Name: SVA Membership Sync
 * Version : 1.0.0
 */


function sva_get_group_leaders( $group_id ){
	
	$leaders = learndash_get_groups_administrators( $group_id );

	
	foreach ( $leaders as $leader ) {
		$hr_id = $leader->get_id();
	}

	
}


function sva_give_membership ( $user_id, $group_id ) {
	$subscription = wcs_get_users_subscriptions($user_id);
	
}

add_action( 'ld_added_group_access', 'sva_give_membership', 10, 2 );