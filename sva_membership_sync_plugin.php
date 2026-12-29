<?php
/**
 * Plugin Name: SVA Membership Sync
 * Description: Sync LearnDash group students with WooCommerce Memberships.
 * Version : 1.0.0
 * Author: Sarvesh Avhad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Entry point
function sva_sync_grant_membership( $user_id, $group_id ) {
	
	$leaders_ids     = learndash_get_groups_administrator_ids( $group_id );
	$first_leader_id = reset( $leaders_ids );

	$leader_memberships = wc_memberships_get_user_memberships( $first_leader_id );
	$leaders_first_membership = reset( $leader_memberships );

	$plan_id = $leaders_first_membership->get_plan_id();
	
	$args = array(
		'plan_id' => $plan_id,
		'user_id' => $user_id,
	);

	$membership = wc_memberships_create_user_membership(
		$args,
		'create'
	);

	update_user_meta( $user_id, '_sva_group_plan_' . $group_id, $plan_id );

	$membership_id = $membership->get_id();
	update_user_meta( $user_id, '_sva_group_membership_' . $group_id, $membership_id );
}

add_action( 'ld_added_group_access', 'sva_sync_grant_membership', 10, 2 );

/**
 * Function to remove student from the group
 */

function sva_sync_remove_membership( $user_id, $group_id ){

    $membership_id = get_user_meta( $user_id, '_sva_group_membership_' . $group_id, true );

	$user_membership = wc_memberships_get_user_membership( $membership_id );

	$user_membership->update_status( 'cancelled' );

	delete_user_meta( $user_id, '_sva_group_plan_' . $group_id );
	delete_user_meta( $user_id, '_sva_group_membership_' . $group_id );
}

add_action( 'ld_removed_group_access', 'sva_sync_remove_membership', 15, 2 );

function sva_sync_group_membership_status( $subscription, $new_status, $old_status ){
	
	$subscription_owner_id = $subscription->get_user_id();
	
	if ( ! learndash_is_group_leader_user( $subscription_owner_id ) ) {
		return;
	}

	$group_ids = learndash_get_administrators_group_ids( $subscription_owner_id );
	$group_id = reset( $group_ids );

	if ( $new_status === 'on-hold' ) {
        $new_status = 'paused';
    }

	$student_ids = learndash_get_groups_user_ids( $group_id );

	foreach ( $student_ids as $student_id ) {
		$membership_id = get_user_meta( $student_id, '_sva_group_membership_' . $group_id, true );
		$membership = wc_memberships_get_user_membership( $membership_id );
		$membership->update_status( $new_status );
	}

}

add_action( 'woocommerce_subscription_status_updated', 'sva_sync_group_membership_status', 15, 3 );