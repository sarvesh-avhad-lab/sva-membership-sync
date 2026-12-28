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
	$first_leader_id = $leaders_ids[0];

	$subscriptions      = wcs_get_users_subscriptions( $first_leader_id );
	$first_subscription = $subscriptions[0];

	$items = $first_subscription->get_items();
	$first_item = $items[0];

	$product_id = $first_item->get_product_id();
	$variation_id = $first_item->get_variation_id();

	// I want store custom field
	
}

add_action( 'ld_added_group_access', 'sva_sync_grant_membership', 10, 2 );

// function to store membership pan id against varation product
function sva_sync_store_membership_plan_id( $loop, $variation_data, $variation ){
	woocommerce_wp_text_input(
        array(
            'id'          => '_sva_membership_plan_id_' . $loop,
            'name'        => '_sva_membership_plan_id[' . $loop . ']',
            'value'       => get_post_meta(
                $variation->ID,
                '_sva_membership_plan_id',
                true
            ),
            'label'       => 'Membership Plan ID',
            'type'        => 'number',
            'desc_tip'    => true,
            'description' => 'Enter the WooCommerce Membership Plan ID for this variation.',
        )
    );
}	

add_action ( 'woocommerce_product_after_variable_attributes', 'sva_sync_store_membership_plan_id', 8, 3 );


function sva_sync_save_membership_plan_id( $variation_id, $i ){
	$name_key = '_sva_membership_plan_id_' . $loop;
	
}

add_action( 'woocommerce_save_product_variation', 'sva_sync_save_membership_plan_id', 9, 2 );