<?php
/**
 * Cart page UX (Figma "Košík – UX", 2026-12):
 * - two columns, sticky order summary (assets/cart.css)
 * - unit price under the product name, price column hidden
 * - summary: subtotal, discounts, shipping as information, "Spolu s DPH, bez dopravy"
 * - remaining amount to free courier shipping (progress bar), also in the mobile sticky bar
 * - collapsed coupon, quantity changes update the cart automatically (assets/cart.js)
 * - no "added to cart" notice on the cart page, trust rows under the summary
 *
 * Built on WooCommerce hooks + the child cart-totals.php template; Medizin's cart.php is not copied.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Courier free-shipping rule for Slovakia, read from the WooCommerce shipping zone.
 *
 * @return array{min: float, ignore_discounts: bool}|null
 */
function heba_cart_free_shipping_rule() {
	static $rule = false;
	if ( false !== $rule ) {
		return $rule;
	}
	$rule = null;
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return $rule;
	}
	$zone = WC_Shipping_Zones::get_zone_matching_package( array(
		'destination' => array( 'country' => 'SK', 'state' => '', 'postcode' => '' ),
	) );
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' !== $method->id ) {
			continue;
		}
		$min = (float) $method->get_option( 'min_amount', 0 );
		if ( $min > 0 && in_array( $method->get_option( 'requires' ), array( 'min_amount', 'either' ), true ) ) {
			$rule = array(
				'min'              => $min,
				'ignore_discounts' => 'yes' === $method->get_option( 'ignore_discounts' ),
			);
		}
		break;
	}
	return $rule;
}

/**
 * Cart amount the free-shipping method compares with min_amount (same as WC_Shipping_Free_Shipping).
 */
function heba_cart_free_shipping_amount() {
	$cart  = WC()->cart;
	$total = $cart->get_displayed_subtotal();
	$rule  = heba_cart_free_shipping_rule();
	if ( $rule && ! $rule['ignore_discounts'] ) {
		$total -= $cart->get_discount_total();
		if ( $cart->display_prices_including_tax() ) {
			$total -= $cart->get_discount_tax();
		}
	}
	return round( $total, wc_get_price_decimals() );
}

/**
 * Shipping options shown as information in the summary (before the customer picks one in checkout).
 *
 * @return array<int, array{label: string, price: string}>
 */
function heba_cart_shipping_info() {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return array();
	}
	$zone  = WC_Shipping_Zones::get_zone_matching_package( array(
		'destination' => array( 'country' => 'SK', 'state' => '', 'postcode' => '' ),
	) );
	$rule  = heba_cart_free_shipping_rule();
	$free  = $rule && heba_cart_free_shipping_amount() >= $rule['min'];
	$rows  = array();
	foreach ( $zone->get_shipping_methods( true ) as $method ) {
		if ( 'free_shipping' === $method->id ) {
			continue;
		}
		$cost = 'flat_rate' === $method->id ? (float) str_replace( ',', '.', (string) $method->get_option( 'cost', 0 ) ) : 0.0;
		if ( $cost > 0 && wc_tax_enabled() && 'taxable' === $method->get_option( 'tax_status' ) ) {
			$cost += array_sum( WC_Tax::calc_shipping_tax( $cost, WC_Tax::get_shipping_tax_rates() ) );
		}
		$is_free = $cost <= 0 || ( $free && 'flat_rate' === $method->id );
		$rows[]  = array(
			'label' => $method->get_title(),
			'price' => $is_free ? __( 'zadarmo', 'medizin' ) : wc_price( $cost ),
		);
	}
	return $rows;
}

/**
 * Order total without shipping (shown as "Spolu – s DPH, bez dopravy").
 */
function heba_cart_total_without_shipping() {
	$cart = WC()->cart;
	return (float) $cart->get_total( 'edit' ) - (float) $cart->get_shipping_total() - (float) $cart->get_shipping_tax();
}

/**
 * Free-shipping progress block (summary + data for the mobile sticky bar).
 */
function heba_cart_free_shipping_html() {
	$rule = heba_cart_free_shipping_rule();
	if ( ! $rule || ! WC()->cart || WC()->cart->is_empty() || ! WC()->cart->needs_shipping() ) {
		return '';
	}
	$amount  = heba_cart_free_shipping_amount();
	$missing = max( 0, $rule['min'] - $amount );
	$pct     = $rule['min'] > 0 ? min( 100, max( 2, round( $amount / $rule['min'] * 100 ) ) ) : 100;
	$done    = $missing <= 0;

	if ( $done ) {
		$text  = esc_html__( 'Máte dopravu kuriérom zadarmo', 'medizin' );
		$short = $text;
	} else {
		/* translators: %s: remaining amount */
		$text  = sprintf( esc_html__( 'Nakúpte ešte za %s a doprava kuriérom je zadarmo', 'medizin' ), '<strong>' . wc_price( $missing ) . '</strong>' );
		/* translators: %s: remaining amount */
		$short = sprintf( esc_html__( 'Ešte %s do dopravy zdarma', 'medizin' ), '<strong>' . wc_price( $missing ) . '</strong>' );
	}

	ob_start();
	?>
	<div class="heba-freeship<?php echo $done ? ' is-done' : ''; ?>" data-pct="<?php echo esc_attr( $pct ); ?>" data-short="<?php echo esc_attr( $short ); ?>">
		<p class="heba-freeship__text" aria-live="polite">
			<span class="heba-freeship__icon" aria-hidden="true"></span>
			<span><?php echo wp_kses_post( $text ); ?></span>
		</p>
		<div class="heba-freeship__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( $pct ); ?>" aria-label="<?php esc_attr_e( 'Doprava zdarma', 'medizin' ); ?>">
			<span style="width: <?php echo esc_attr( $pct ); ?>%"></span>
		</div>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Unit price under the product name (the price column is hidden by CSS).
 */
add_action( 'woocommerce_after_cart_item_name', function ( $cart_item ) {
	if ( ! is_cart() || empty( $cart_item['data'] ) ) {
		return;
	}
	echo '<div class="heba-cart-unit">' . wp_kses_post( WC()->cart->get_product_price( $cart_item['data'] ) ) . ' / ' . esc_html__( 'ks', 'medizin' ) . '</div>';
}, 5 );

/**
 * Trust rows under the summary.
 */
add_action( 'woocommerce_after_cart_totals', function () {
	?>
	<ul class="heba-cart-trust">
		<li class="heba-cart-trust__ship"><?php esc_html_e( 'Doručenie kuriérom GLS alebo osobný odber v predajni v Galante', 'medizin' ); ?></li>
		<li class="heba-cart-trust__pay"><?php esc_html_e( 'Platba kartou, Apple Pay, Google Pay, prevodom alebo na dobierku', 'medizin' ); ?></li>
		<li class="heba-cart-trust__phone"><?php echo wp_kses_post( __( 'Poradíme: <a href="tel:+421317804150">031 / 780 41 50</a> · Po–Pi 8:30–16:00', 'medizin' ) ); ?></li>
	</ul>
	<?php
} );

/**
 * Assets only on the cart page.
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	$dir = get_stylesheet_directory();
	$uri = get_stylesheet_directory_uri();
	wp_enqueue_style( 'heba-cart', $uri . '/assets/cart.css', array( 'heba-style' ), filemtime( $dir . '/assets/cart.css' ) );
	wp_enqueue_script( 'heba-cart', $uri . '/assets/cart.js', array( 'jquery', 'wc-cart' ), filemtime( $dir . '/assets/cart.js' ), true );
}, 20 );

/**
 * Heading above the items: "Košík · 3 položky" (Medizin shows only the breadcrumb).
 */
add_action( 'woocommerce_before_cart', function () {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	?>
	<div class="heba-cart-head">
		<h1 class="heba-cart-head__title"><?php esc_html_e( 'Košík', 'medizin' ); ?></h1>
		<span class="heba-cart-head__count"><?php echo esc_html( $count . ' ' . ( 1 === $count ? 'položka' : ( $count >= 2 && $count <= 4 ? 'položky' : 'položiek' ) ) ); ?></span>
	</div>
	<?php
}, 5 );
