<?php
/**
 * Mobile header (<= 960px, where the bottom navigation is shown).
 *
 * Medizin header-03 is a desktop layout: branding 25 % + header-right 75 %, both flex-shrink:0.
 * On mobile header-right becomes width:auto and takes its content width
 * (FiboSearch min-width 230px + cart + account + burger, ~460px at 390px viewport),
 * so the cart, account and burger icons were pushed off-screen.
 * The layout itself lives in style.css ("MOBILE HEADER"); cart, account and categories
 * stay reachable in the bottom navigation.
 *
 * This file adds the cart item count to the bottom navigation "Košík",
 * because the header mini-cart (the only count indicator) is hidden on mobile.
 *
 * @package Heba
 */

defined( 'ABSPATH' ) || exit;

/**
 * Markup of the cart count badge in the bottom navigation.
 *
 * @return string
 */
function heba_mobile_cart_count_html() {
	$count = 0;
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$count = (int) WC()->cart->get_cart_contents_count();
	}

	return sprintf(
		'<span class="mbm-cart-count%1$s" data-count="%2$d">%2$d</span>',
		$count > 0 ? '' : ' is-empty',
		$count
	);
}

/**
 * Keep the badge in sync after AJAX add to cart / cart updates.
 */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	$fragments['span.mbm-cart-count'] = heba_mobile_cart_count_html();

	return $fragments;
} );
