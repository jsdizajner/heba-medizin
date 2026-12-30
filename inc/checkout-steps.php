<?php
/**
 * Checkout redesign (Figma "Pokladňa – UX", approved by Julo 30.12.2026).
 *
 * Kept on purpose: 3 steps of ThemeHigh Multistep Checkout (many senior customers).
 *
 *  1) Step names: Vaše údaje / Doprava a platba / Kontrola a objednanie.
 *  2) Payment choice moves to step 2 ("Doprava a platba"). The order button, terms and total stay in
 *     step 3. WooCommerce re-renders checkout/payment.php on every update_checkout (fragment
 *     .woocommerce-checkout-payment), so the child payment.php prints only the methods and the
 *     place-order block is printed once in step 3 (terms state is not lost on refresh).
 *  3) "Vaša objednávka" summary next to every step (under the stepper on mobile, collapsed),
 *     refreshed with the same update_checkout call (fragment .heba-co-summary).
 *  4) Coupon inside the summary, same look and behaviour as in the cart (toggle, field, chips).
 *  5) Shipping and payment cards with icons, short description and price on the right.
 *  6) Ship-to-different-address checkbox moves from step 2 to step 1 (it is part of "údaje").
 *
 * Front end: assets/checkout.css, assets/checkout.js.
 */

defined( 'ABSPATH' ) || exit;

/* -------------------------------------------------------------------------------------------- */
/* Helpers                                                                                      */
/* -------------------------------------------------------------------------------------------- */

/**
 * Inline line icons (24 px grid, colour from CSS currentColor).
 */
function heba_co_icon( $name ) {
	$paths = array(
		'bank'  => '<path d="M3 9.5 12 4l9 5.5"/><path d="M4 9.5h16"/><path d="M6 12v6M10 12v6M14 12v6M18 12v6"/><path d="M3.5 20.5h17"/>',
		'card'  => '<rect x="2.5" y="5.5" width="19" height="13" rx="2"/><path d="M2.5 9.5h19"/><path d="M6 15h4"/>',
		'cod'   => '<circle cx="15" cy="7" r="4"/><path d="M16.3 5.6a1.9 1.9 0 1 0 0 2.8M13 6.6h2.4M13 7.6h2.4"/><path d="M2 15h3l3.5-1.5h3a1.5 1.5 0 0 1 0 3H9"/><path d="M11.5 16.5l5-1.8a1.5 1.5 0 0 1 1.3 2.6L12 20.5H5.5L2 20"/>',
		'store' => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9h18v2a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0z"/><path d="M5 13v7h14v-7"/><path d="M10 20v-4h4v4"/>',
		'truck' => '<path d="M2.5 6.5h11v10h-11z"/><path d="M13.5 10h4l3 3.5v3h-7"/><circle cx="6.5" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
		'tag'   => '<path d="M3 12.2V4h8.2l9.3 9.3-8.2 8.2z"/><circle cx="7.5" cy="8.5" r="1.3"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="heba-co-icon heba-co-icon--' . esc_attr( $name ) . '" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * URL of a file in uploads if it exists (test and live share the media library structure).
 */
function heba_co_upload_url( $relative ) {
	$uploads = wp_get_upload_dir();
	if ( empty( $uploads['basedir'] ) || ! file_exists( trailingslashit( $uploads['basedir'] ) . $relative ) ) {
		return '';
	}
	return trailingslashit( $uploads['baseurl'] ) . $relative;
}

/**
 * Delivery type of the chosen shipping rate: pickup, parcel (GLS ParcelShop/box) or courier.
 *
 * @return string
 */
function heba_co_chosen_delivery() {
	if ( ! WC()->session || ! WC()->shipping() ) {
		return 'courier';
	}
	$chosen = (array) WC()->session->get( 'chosen_shipping_methods', array() );
	foreach ( WC()->shipping()->get_packages() as $i => $package ) {
		$rate_id = $chosen[ $i ] ?? '';
		if ( empty( $package['rates'][ $rate_id ] ) ) {
			continue;
		}
		$rate = $package['rates'][ $rate_id ];
		if ( 'local_pickup' === $rate->get_method_id() || 'pickup_location' === $rate->get_method_id() ) {
			return 'pickup';
		}
		if ( false !== stripos( $rate->get_label(), 'parcel' ) ) {
			return 'parcel';
		}
	}
	return 'courier';
}

/**
 * Price label for the right side of a card: "4,00 €", "+2,00 €" or "Zdarma".
 */
function heba_co_price_label( $amount, $plus = false ) {
	if ( $amount <= 0 ) {
		return '<span class="heba-co-price heba-co-price--free">' . esc_html__( 'Zdarma', 'medizin' ) . '</span>';
	}
	return '<span class="heba-co-price">' . ( $plus ? '+' : '' ) . wp_kses_post( wc_price( $amount ) ) . '</span>';
}

/* -------------------------------------------------------------------------------------------- */
/* 1) Step names                                                                                */
/* -------------------------------------------------------------------------------------------- */

add_filter( 'thwmsc_steps_front_end', function ( $steps ) {
	$titles = array(
		'billing'      => __( 'Vaše údaje', 'medizin' ),
		'shipping'     => __( 'Doprava a platba', 'medizin' ),
		'order_review' => __( 'Kontrola a objednanie', 'medizin' ),
	);
	if ( is_array( $steps ) ) {
		foreach ( $titles as $key => $title ) {
			if ( isset( $steps[ $key ] ) && is_array( $steps[ $key ] ) ) {
				$steps[ $key ]['title'] = $title;
			}
		}
	}
	return $steps;
}, 20 );

/* -------------------------------------------------------------------------------------------- */
/* 2) Payment in step 2, order button in step 3                                                 */
/* -------------------------------------------------------------------------------------------- */

add_action( 'wp', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || is_checkout_pay_page() ) {
		return;
	}

	// Medizin prints the payment block (with the heading "Payment information") after the review.
	remove_action( 'woocommerce_checkout_after_order_review', 'woocommerce_checkout_payment', 20 );
	remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );
	heba_co_remove_method_hook( 'woocommerce_checkout_after_order_review', 'template_checkout_payment_title' );

	// Step 2 = woocommerce_checkout_shipping (shipping methods come from form-shipping.php at 10).
	add_action( 'woocommerce_checkout_shipping', 'heba_co_payment_section', 30 );

	// Step 3: review card, then terms + total + order button.
	add_action( 'woocommerce_checkout_order_review', 'heba_co_review_card', 5 );
	add_action( 'woocommerce_checkout_order_review', 'heba_co_place_order_block', 30 );

	// Coupon lives in the summary now.
	remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );

	// Ship to a different address: step 1, below the billing fields.
	add_action( 'woocommerce_after_checkout_billing_form', 'heba_co_ship_to_different_address', 20 );
}, 20 );

/**
 * Remove a hook added by a theme class instance whose object we can't reach.
 */
function heba_co_remove_method_hook( $hook, $method ) {
	global $wp_filter;
	if ( empty( $wp_filter[ $hook ] ) || ! ( $wp_filter[ $hook ] instanceof WP_Hook ) ) {
		return;
	}
	foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
		foreach ( $callbacks as $cb ) {
			if ( is_array( $cb['function'] ) && isset( $cb['function'][1] ) && $method === $cb['function'][1] ) {
				remove_action( $hook, $cb['function'], $priority );
			}
		}
	}
}

/**
 * Child checkout/payment.php prints only the methods (no place-order block).
 * Not on the order-pay page, which uses its own form.
 */
add_filter( 'wc_get_template', function ( $template, $template_name ) {
	if ( 'checkout/payment.php' !== $template_name || ( function_exists( 'is_checkout_pay_page' ) && is_checkout_pay_page() ) ) {
		return $template;
	}
	$methods_only = get_stylesheet_directory() . '/woocommerce/checkout/payment-methods-only.php';
	return file_exists( $methods_only ) ? $methods_only : $template;
}, 20, 2 );

function heba_co_payment_section() {
	if ( ! WC()->cart || ! WC()->cart->needs_payment() ) {
		return;
	}
	echo '<section class="heba-co-card heba-co-card--payment">';
	echo '<h3 class="heba-co-card__title">' . esc_html__( 'Ako zaplatíte?', 'medizin' ) . '</h3>';
	woocommerce_checkout_payment();
	echo '</section>';
}

/**
 * Step 3 card "Skontrolujte objednávku" (filled by checkout.js from the form when step 3 opens).
 */
function heba_co_review_card() {
	?>
	<section class="heba-co-card heba-co-review" aria-labelledby="heba-co-review-title">
		<h3 class="heba-co-card__title" id="heba-co-review-title"><?php esc_html_e( 'Skontrolujte objednávku', 'medizin' ); ?></h3>
		<div class="heba-co-review__row">
			<div>
				<h4><?php esc_html_e( 'Doručenie', 'medizin' ); ?></h4>
				<p class="heba-co-review__address" data-heba-review="address"></p>
				<p class="heba-co-review__contact" data-heba-review="contact"></p>
			</div>
			<button type="button" class="heba-co-link" data-heba-goto="0"><?php esc_html_e( 'Zmeniť', 'medizin' ); ?></button>
		</div>
		<div class="heba-co-review__row">
			<div>
				<h4><?php esc_html_e( 'Doprava a platba', 'medizin' ); ?></h4>
				<p data-heba-review="methods"></p>
			</div>
			<button type="button" class="heba-co-link" data-heba-goto="1"><?php esc_html_e( 'Zmeniť', 'medizin' ); ?></button>
		</div>
	</section>
	<?php
}

/**
 * Terms, total and the order button (former bottom of checkout/payment.php). Printed once.
 * The total above the button comes from inc/checkout-ux.php (woocommerce_review_order_before_submit)
 * and is refreshed through the fragment below.
 */
function heba_co_place_order_block() {
	$order_button_text = apply_filters( 'woocommerce_order_button_text', __( 'Place order', 'woocommerce' ) );
	?>
	<section class="heba-co-card heba-co-card--submit">
		<div class="form-row place-order">
			<noscript>
				<?php
				/* translators: $1 and $2 opening and closing emphasis tags respectively */
				printf( esc_html__( 'Since your browser does not support JavaScript, or it is disabled, please ensure you click the %1$sUpdate Totals%2$s button before placing your order. You may be charged more than the amount stated above if you fail to do so.', 'woocommerce' ), '<em>', '</em>' );
				?>
				<br/><button type="submit" class="button alt" name="woocommerce_checkout_update_totals" value="<?php esc_attr_e( 'Update totals', 'woocommerce' ); ?>"><?php esc_html_e( 'Update totals', 'woocommerce' ); ?></button>
			</noscript>

			<?php wc_get_template( 'checkout/terms.php' ); ?>

			<?php do_action( 'woocommerce_review_order_before_submit' ); ?>

			<?php echo apply_filters( 'woocommerce_order_button_html', '<button type="submit" class="button alt" name="woocommerce_checkout_place_order" id="place_order" value="' . esc_attr( $order_button_text ) . '" data-value="' . esc_attr( $order_button_text ) . '">' . esc_html( $order_button_text ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php do_action( 'woocommerce_review_order_after_submit' ); ?>

			<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
		</div>
	</section>
	<?php
}

function heba_co_ship_to_different_address() {
	if ( ! WC()->cart || ! WC()->cart->needs_shipping_address() ) {
		return;
	}
	$checkout = WC()->checkout();
	$checked  = apply_filters( 'woocommerce_ship_to_different_address_checked', 'shipping' === get_option( 'woocommerce_ship_to_destination' ) ? 1 : 0 );
	?>
	<div id="ship-to-different-address" class="heba-co-ship-to">
		<label class="woocommerce-form__label woocommerce-form__label-for-checkbox checkbox">
			<input id="ship-to-different-address-checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" <?php checked( $checked, 1 ); ?> type="checkbox" name="ship_to_different_address" value="1" />
			<span><?php esc_html_e( 'Doručiť na inú adresu, než je fakturačná', 'medizin' ); ?></span>
		</label>
	</div>
	<div class="shipping_address">
		<?php do_action( 'woocommerce_before_checkout_shipping_form', $checkout ); ?>
		<div class="woocommerce-shipping-fields__field-wrapper">
			<?php
			foreach ( $checkout->get_checkout_fields( 'shipping' ) as $key => $field ) {
				woocommerce_form_field( $key, $field, $checkout->get_value( $key ) );
			}
			?>
		</div>
		<?php do_action( 'woocommerce_after_checkout_shipping_form', $checkout ); ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------------------------- */
/* 5) Shipping cards: icon, description, price                                                  */
/* -------------------------------------------------------------------------------------------- */

add_filter( 'woocommerce_cart_shipping_method_full_label', function ( $label, $method ) {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || ( function_exists( 'heba_is_review_shipping' ) && heba_is_review_shipping() ) ) {
		return $label;
	}

	$cost = (float) $method->get_cost();
	if ( WC()->cart && WC()->cart->display_prices_including_tax() ) {
		$cost += array_sum( (array) $method->get_taxes() );
	}

	$type = $method->get_method_id();
	if ( 'local_pickup' === $type || 'pickup_location' === $type ) {
		$icon = heba_co_icon( 'store' );
		$desc = __( 'Clementisove sady 1614, Galanta · Po–Pia 8:30–16:00', 'medizin' );
	} else {
		$gls  = heba_co_upload_url( '2026/11/gls-logo.png' );
		$is_gls = false !== stripos( $method->get_label(), 'gls' );
		$icon = ( $is_gls && $gls ) ? '<img class="heba-co-logo" src="' . esc_url( $gls ) . '" alt="GLS" width="56" height="24">' : heba_co_icon( 'truck' );
		$desc = false !== stripos( $method->get_label(), 'parcel' )
			? __( 'Vyzdvihnete si v GLS ParcelShope alebo boxe.', 'medizin' )
			: __( 'Na adresu z prvého kroku.', 'medizin' );
	}

	return '<span class="heba-co-opt">'
		. '<span class="heba-co-opt__icon">' . $icon . '</span>'
		. '<span class="heba-co-opt__text"><span class="heba-co-opt__title">' . esc_html( $method->get_label() ) . '</span>'
		. '<span class="heba-co-opt__desc" data-heba-desc="' . esc_attr( $type ) . '">' . esc_html( $desc ) . '</span></span>'
		. heba_co_price_label( $cost )
		. '</span>';
}, 20, 2 );

/* -------------------------------------------------------------------------------------------- */
/* 3) + 4) Summary next to the steps, coupon inside it                                          */
/* -------------------------------------------------------------------------------------------- */

add_action( 'thwmsc_multi_step_tab_panels', function () {
	echo heba_co_summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}, 40 );

add_filter( 'woocommerce_update_order_review_fragments', function ( $fragments ) {
	$fragments['aside.heba-co-summary'] = heba_co_summary_html();
	return $fragments;
} );

function heba_co_summary_html() {
	$cart = WC()->cart;
	if ( ! $cart ) {
		return '';
	}

	$count          = $cart->get_cart_contents_count();
	$total          = (float) $cart->get_total( 'edit' );
	$shipping_gross = (float) $cart->get_shipping_total() + (float) $cart->get_shipping_tax();
	$fees_gross     = 0.0;
	foreach ( $cart->get_fees() as $fee ) {
		$fees_gross += (float) $fee->total + (float) $fee->tax;
	}
	$before_delivery = max( 0, $total - $shipping_gross - $fees_gross );

	ob_start();
	?>
	<aside class="heba-co-summary" aria-label="<?php esc_attr_e( 'Vaša objednávka', 'medizin' ); ?>">
		<button type="button" class="heba-co-summary__toggle" aria-expanded="false" aria-controls="heba-co-summary-body">
			<span class="heba-co-summary__toggle-label">
				<?php
				/* translators: %d: number of items */
				printf( esc_html__( 'Vaša objednávka (%d ks)', 'medizin' ), (int) $count );
				?>
			</span>
			<span class="heba-co-summary__toggle-total">
				<span class="heba-co-when-step-0"><?php echo wp_kses_post( wc_price( $before_delivery ) ); ?></span>
				<span class="heba-co-when-later"><?php echo wp_kses_post( wc_price( $total ) ); ?></span>
			</span>
		</button>

		<div class="heba-co-summary__body" id="heba-co-summary-body">
			<h3 class="heba-co-summary__title"><?php esc_html_e( 'Vaša objednávka', 'medizin' ); ?></h3>

			<ul class="heba-co-summary__items">
				<?php
				foreach ( $cart->get_cart() as $key => $item ) :
					$product = isset( $item['data'] ) ? $item['data'] : null;
					if ( ! $product || ! $product->exists() || $item['quantity'] <= 0 ) {
						continue;
					}
					$name = $product->get_name();
					if ( '' === trim( $name ) && $product->get_parent_id() ) {
						$parent = wc_get_product( $product->get_parent_id() );
						$name   = $parent ? $parent->get_name() : $name;
					}
					?>
					<li class="heba-co-summary__item">
						<span class="heba-co-summary__thumb"><?php echo $product->get_image( array( 64, 64 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span class="heba-co-summary__name">
							<?php echo esc_html( $name ); ?>
							<span class="heba-co-summary__qty"><?php echo esc_html( sprintf( '%d ks', (int) $item['quantity'] ) ); ?></span>
						</span>
						<span class="heba-co-summary__line"><?php echo wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<dl class="heba-co-summary__rows">
				<div class="heba-co-summary__row">
					<dt><?php esc_html_e( 'Medzisúčet', 'medizin' ); ?></dt>
					<dd><?php wc_cart_totals_subtotal_html(); ?></dd>
				</div>

				<?php if ( $cart->get_discount_total() > 0 ) : ?>
					<div class="heba-co-summary__row heba-co-summary__row--discount">
						<dt><?php esc_html_e( 'Zľava', 'medizin' ); ?></dt>
						<dd>−<?php echo wp_kses_post( wc_price( (float) $cart->get_discount_total() + ( $cart->display_prices_including_tax() ? (float) $cart->get_discount_tax() : 0 ) ) ); ?></dd>
					</div>
				<?php endif; ?>

				<div class="heba-co-summary__row heba-co-summary__row--shipping">
					<dt><?php esc_html_e( 'Doprava', 'medizin' ); ?></dt>
					<dd>
						<span class="heba-co-when-step-0"><?php esc_html_e( 'v ďalšom kroku', 'medizin' ); ?></span>
						<span class="heba-co-when-later"><?php echo $shipping_gross > 0 ? wp_kses_post( wc_price( $shipping_gross ) ) : esc_html__( 'Zdarma', 'medizin' ); ?></span>
					</dd>
				</div>

				<?php foreach ( $cart->get_fees() as $fee ) : ?>
					<div class="heba-co-summary__row heba-co-when-later">
						<dt><?php echo esc_html( $fee->name ); ?></dt>
						<dd>+<?php echo wp_kses_post( wc_price( (float) $fee->total + (float) $fee->tax ) ); ?></dd>
					</div>
				<?php endforeach; ?>

				<div class="heba-co-summary__row heba-co-summary__row--total">
					<dt>
						<span class="heba-co-when-step-0"><?php esc_html_e( 'Spolu zatiaľ', 'medizin' ); ?></span>
						<span class="heba-co-when-later"><?php esc_html_e( 'Spolu k úhrade', 'medizin' ); ?></span>
					</dt>
					<dd>
						<span class="heba-co-when-step-0"><?php echo wp_kses_post( wc_price( $before_delivery ) ); ?></span>
						<span class="heba-co-when-later"><?php echo wp_kses_post( wc_price( $total ) ); ?></span>
					</dd>
				</div>
			</dl>

			<?php heba_co_coupon_html(); ?>

			<p class="heba-co-summary__note"><?php esc_html_e( 'Ceny sú s DPH.', 'medizin' ); ?></p>
			<a class="heba-co-summary__edit" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'Upraviť košík', 'medizin' ); ?></a>
		</div>
	</aside>
	<?php
	return ob_get_clean();
}

/**
 * Coupon: same parts as in the cart (toggle, field + button, applied codes as chips with ×).
 * No <form> here: the summary sits inside form.checkout. checkout.js sends the AJAX requests.
 */
function heba_co_coupon_html() {
	if ( ! wc_coupons_enabled() ) {
		return;
	}
	$applied = WC()->cart->get_applied_coupons();
	?>
	<div class="heba-co-coupon">
		<?php if ( $applied ) : ?>
			<ul class="heba-co-coupon__chips">
				<?php foreach ( $applied as $code ) : ?>
					<li class="heba-co-coupon__chip">
						<?php echo heba_co_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><?php echo esc_html( strtoupper( $code ) ); ?></span>
						<button type="button" class="heba-co-coupon__remove" data-coupon="<?php echo esc_attr( $code ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s coupon code */ __( 'Odstrániť kód %s', 'medizin' ), strtoupper( $code ) ) ); ?>">×</button>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<button type="button" class="heba-co-coupon__toggle heba-co-link" aria-expanded="false" aria-controls="heba-co-coupon-panel">
			<?php echo heba_co_icon( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span><?php esc_html_e( 'Mám zľavový kód', 'medizin' ); ?></span>
		</button>
		<div class="heba-co-coupon__panel" id="heba-co-coupon-panel" hidden>
			<label for="heba-co-coupon-code" class="screen-reader-text"><?php esc_html_e( 'Zľavový kód', 'medizin' ); ?></label>
			<input type="text" id="heba-co-coupon-code" class="input-text" autocomplete="off" placeholder="<?php esc_attr_e( 'Zľavový kód', 'medizin' ); ?>">
			<button type="button" class="button heba-co-coupon__apply"><?php esc_html_e( 'Použiť', 'medizin' ); ?></button>
			<div class="heba-co-coupon__msg" role="alert"></div>
		</div>
	</div>
	<?php
}

/* -------------------------------------------------------------------------------------------- */
/* Assets                                                                                       */
/* -------------------------------------------------------------------------------------------- */

add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || is_checkout_pay_page() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'heba-checkout', $uri . '/assets/checkout.css', array( 'heba-style' ), filemtime( $dir . '/assets/checkout.css' ) );
	wp_enqueue_script( 'heba-checkout', $uri . '/assets/checkout.js', array( 'jquery', 'wc-checkout' ), filemtime( $dir . '/assets/checkout.js' ), true );
	wp_localize_script(
		'heba-checkout',
		'hebaCheckout',
		array(
			'next'  => array(
				__( 'Pokračovať na dopravu a platbu', 'medizin' ),
				__( 'Pokračovať na kontrolu', 'medizin' ),
			),
			'prev'  => array(
				'',
				__( 'Späť na údaje', 'medizin' ),
				__( 'Späť na dopravu a platbu', 'medizin' ),
			),
			'step'  => __( 'Krok %1$d z %2$d', 'medizin' ),
			'empty' => __( 'Napíšte zľavový kód.', 'medizin' ),
		)
	);
}, 25 );
