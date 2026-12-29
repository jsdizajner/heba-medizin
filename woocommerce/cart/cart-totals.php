<?php
/**
 * Cart totals
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/cart/cart-totals.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://docs.woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="cart_totals <?php echo ( WC()->customer->has_calculated_shipping() ) ? 'calculated_shipping' : ''; ?>" data-count="<?php echo esc_attr( WC()->cart->get_cart_contents_count() ); ?>">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<h2><?php esc_html_e( 'Súhrn objednávky', 'medizin' ); ?></h2>

	<table cellspacing="0" class="shop_table shop_table_responsive">
		<tr class="cart-subtotal">
			<th><?php esc_html_e( 'Subtotal', 'woocommerce' ); ?></th>
			<td data-title="<?php esc_attr_e( 'Subtotal', 'woocommerce' ); ?>"><?php wc_cart_totals_subtotal_html(); ?></td>
		</tr>

		<?php
		// One "Zľava" row; the codes themselves are listed (and removed) under the coupon field below.
		$heba_discount = WC()->cart->get_discount_total() + ( WC()->cart->display_prices_including_tax() ? WC()->cart->get_discount_tax() : 0 );
		if ( $heba_discount > 0 ) :
			?>
			<tr class="cart-discount heba-discount-total">
				<th><?php esc_html_e( 'Zľava', 'medizin' ); ?></th>
				<td data-title="<?php esc_attr_e( 'Zľava', 'medizin' ); ?>">&minus;<?php echo wp_kses_post( wc_price( $heba_discount ) ); ?></td>
			</tr>
		<?php endif; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
			<tr class="fee">
				<th><?php echo esc_html( $fee->name ); ?></th>
				<td data-title="<?php echo esc_attr( $fee->name ); ?>"><?php wc_cart_totals_fee_html( $fee ); ?></td>
			</tr>
		<?php endforeach; ?>

		<?php
		// Shipping is chosen in checkout; here it is information only and not part of "Spolu".
		$heba_shipping = WC()->cart->needs_shipping() && function_exists( 'heba_cart_shipping_info' ) ? heba_cart_shipping_info() : array();
		if ( $heba_shipping ) :
			?>
			<tr class="heba-shipping-info">
				<th><?php esc_html_e( 'Doprava', 'medizin' ); ?></th>
				<td data-title="<?php esc_attr_e( 'Doprava', 'medizin' ); ?>">
					<?php foreach ( $heba_shipping as $row ) : ?>
						<span class="heba-shipping-info__row"><?php echo esc_html( $row['label'] ); ?> <?php echo wp_kses_post( $row['price'] ); ?></span>
					<?php endforeach; ?>
				</td>
			</tr>
		<?php endif; ?>

		<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

		<tr class="order-total">
			<th>
				<?php esc_html_e( 'Spolu', 'medizin' ); ?>
				<small class="heba-order-total-note"><?php echo $heba_shipping ? esc_html__( 's DPH, bez dopravy', 'medizin' ) : esc_html__( 's DPH', 'medizin' ); ?></small>
			</th>
			<td data-title="<?php esc_attr_e( 'Spolu', 'medizin' ); ?>"><?php echo wp_kses_post( wc_price( function_exists( 'heba_cart_total_without_shipping' ) ? heba_cart_total_without_shipping() : WC()->cart->get_total( 'edit' ) ) ); ?></td>
		</tr>

		<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>
	</table>

	<?php echo function_exists( 'heba_cart_free_shipping_html' ) ? heba_cart_free_shipping_html() : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside. ?>

	<div class="wc-proceed-to-checkout">
		<?php do_action( 'woocommerce_proceed_to_checkout' ); ?>
	</div>

	<?php if ( wc_coupons_enabled() ) : ?>
		<?php
		// Replaces Medizin's coupon block (removed by assets/cart.js); the cart form wraps the totals,
		// so the native apply_coupon / remove_coupon AJAX flow works.
		$heba_codes = WC()->cart->get_applied_coupons();
		?>
		<details class="heba-coupon"<?php echo $heba_codes ? ' open' : ''; ?>>
			<summary class="heba-coupon__toggle"><?php echo $heba_codes ? esc_html__( 'Zľavové kódy', 'medizin' ) : esc_html__( 'Mám zľavový kód', 'medizin' ); ?></summary>
			<?php if ( $heba_codes ) : ?>
				<ul class="heba-coupon__list">
					<?php
					foreach ( $heba_codes as $code ) :
						$coupon = new WC_Coupon( $code );
						$amount = WC()->cart->get_coupon_discount_amount( $code, WC()->cart->display_cart_ex_tax );
						?>
						<li class="heba-coupon__chip">
							<span class="heba-coupon__code"><?php echo esc_html( wc_strtoupper( $code ) ); ?></span>
							<span class="heba-coupon__amount">
								<?php
								if ( $amount > 0 ) {
									echo '&minus;' . wp_kses_post( wc_price( $amount ) );
								} elseif ( $coupon->get_free_shipping() ) {
									esc_html_e( 'doprava zdarma', 'medizin' );
								}
								?>
							</span>
							<a href="<?php echo esc_url( add_query_arg( 'remove_coupon', rawurlencode( $code ), wc_get_cart_url() ) ); ?>" class="woocommerce-remove-coupon heba-coupon__remove" data-coupon="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Odstrániť kód %s', 'medizin' ), wc_strtoupper( $code ) ) ); ?>">&times;</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<div class="heba-coupon__form coupon">
				<label for="coupon_code" class="screen-reader-text"><?php esc_html_e( 'Coupon:', 'woocommerce' ); ?></label>
				<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Zadajte kód', 'medizin' ); ?>" autocomplete="off" />
				<button type="submit" class="button" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>"><?php esc_html_e( 'Použiť', 'medizin' ); ?></button>
			</div>
			<?php if ( $heba_codes ) : ?>
				<p class="heba-coupon__hint"><?php esc_html_e( 'Ďalší kód zadajte do políčka. Niektoré kódy sa nedajú kombinovať.', 'medizin' ); ?></p>
			<?php endif; ?>
		</details>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div>
