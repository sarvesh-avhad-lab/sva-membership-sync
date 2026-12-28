<?php
/**
 * Plugin Name: SVA Membership Sync
 * Description: Sync LearnDash group students with WooCommerce Memberships.
 * Version : 1.0.0
 * Author: Sarvesh Avhad
 */

// Entry point
function sva_sync_grant_membership( $user_id, $group_id ) {
	
	$leaders_ids     = learndash_get_groups_administrator_ids( $group_id );
	$first_leader_id = $leaders_ids[0];

	$subscriptions      = wcs_get_users_subscriptions( $first_leader_id );
	$first_subscription = $subscriptions[0];

	$items = $first_subscription->get_items();
	$first_item = $items[0];

	$product_id = $first_item->get_product_id();
	$variation_id = $first_item->get_variation_id();
	
}

add_action( 'ld_added_group_access', 'sva_grant_membership', 10, 2 );