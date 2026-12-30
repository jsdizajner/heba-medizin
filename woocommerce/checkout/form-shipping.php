<?php
/**
 * Checkout shipping information form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/form-shipping.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.6.0
 * @global WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;
?>

<div id="shipping-in-form">
	<?php
	/*
	 * heba-medizin: the "ship to a different address" checkbox and the shipping address fields are in
	 * step 1 (inc/checkout-steps.php, heba_co_ship_to_different_address). This step holds only the
	 * shipping methods; the payment methods follow (heba_co_payment_section).
	 */
	?>
	<?php if ( WC()->cart->needs_shipping() && WC()->cart->show_shipping() ) : ?>

		<section class="heba-co-card heba-co-card--shipping">
			<h3 class="heba-co-card__title"><?php esc_html_e( 'Ako vám to doručíme?', 'medizin' ); ?></h3>

			<?php do_action( 'woocommerce_cart_totals_before_shipping' ); ?>

			<?php wc_cart_totals_shipping_html(); ?>

			<?php do_action( 'woocommerce_cart_totals_after_shipping' ); ?>
		</section>

	<?php endif; ?>
</div>
