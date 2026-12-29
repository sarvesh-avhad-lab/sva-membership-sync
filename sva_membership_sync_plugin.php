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

// $my_group_id = 0;

// Entry point
function sva_sync_grant_membership( $user_id, $group_id ) {
	$leaders_ids     = learndash_get_groups_administrator_ids( $group_id );
	$first_leader_id = reset( $leaders_ids );

	$subscriptions      = wcs_get_users_subscriptions( $first_leader_id );
	$first_subscription = reset( $subscriptions );

	$items = $first_subscription->get_items();
	$first_item = reset( $items );

	$product_id = $first_item->get_product_id();
	$variation_id = $first_item->get_variation_id();

	
	// get membership plan id
	
	$plan_id = get_post_meta(
		$variation_id,
		'_sva_membership_plan_id',
		true
	);

	// user id is student id
	

	$args = array(
		'plan_id' => $plan_id,
		'user_id' => $user_id,
	);

	$membership = wc_memberships_create_user_membership(
		$args,
		'create'
	);

	// save the plan id of the student
	update_user_meta( $user_id, '_sva_group_plan_' . $group_id, $plan_id );

	$membership_id = $membership->get_id();
	update_user_meta( $user_id, '_sva_group_membership_' . $group_id, $membership_id );

	// global $my_group_id;
    // global $my_group_id = $group_id;
}

add_action( 'ld_added_group_access', 'sva_sync_grant_membership', 10, 2 );

/**
 * Function to remove student from the group
 */

function sva_sync_remove_membership( $user_id, $group_id ){

    $membership_id = get_user_meta( $user_id, '_sva_group_membership_' . $group_id, true );

	$user_membership = wc_memberships_get_user_membership( $membership_id );

	// wp_delete_post( $user_membership->get_id() );
	// delete_user_meta( $user_id, '_sva_group_plan_' . $group_id );

	$user_membership->update_status( 'cancelled' );

	delete_user_meta( $user_id, '_sva_group_plan_' . $group_id );
	delete_user_meta( $user_id, '_sva_group_membership_' . $group_id );
}

add_action( 'ld_removed_group_access', 'sva_sync_remove_membership', 15, 2 );

//  membership pan id -->against--> varation product
function sva_sync_store_membership_plan_id( $loop, $variation_data, $variation ){
	woocommerce_wp_text_input(
        array(
            'id'          => '_sva_membership_plan_id_' . $loop,
            'name'        => '_sva_membership_plan_id_' . $loop,
            'value'       => get_post_meta( $variation->ID, '_sva_membership_plan_id', true ),
            'label'       => 'Membership Plan ID',
            'type'        => 'number',
            'desc_tip'    => true,
            'description' => 'Enter the WooCommerce Membership Plan ID for this variation.',
        )
    );
}	

add_action ( 'woocommerce_product_after_variable_attributes', 'sva_sync_store_membership_plan_id', 8, 3 );


// Save Membership Plan ID for each variation.
function sva_sync_save_membership_plan_id( $variation_id, $i ) {

    $field_name = '_sva_membership_plan_id_' . $i;

    $plan_id = absint(
        wp_unslash( $_POST[ $field_name ] )
    );

    update_post_meta(
        $variation_id,
        '_sva_membership_plan_id',
        $plan_id
    );
}

add_action( 'woocommerce_save_product_variation', 'sva_sync_save_membership_plan_id', 10, 2 );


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