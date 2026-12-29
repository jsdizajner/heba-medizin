/**
 * Cart page (inc/cart-ux.php):
 * - quantity changes update the cart automatically (native WooCommerce "update_cart" AJAX)
 * - Medizin's coupon block is removed; the coupon field lives in the summary (cart-totals.php)
 */
jQuery(function ($) {
	var timer = null;

	function cleanup() {
		// Only one #coupon_code may exist, WooCommerce's cart.js reads it by id.
		$('.woocommerce-cart-form .cart-collaterals-wrap .coupon-wrap').remove();
	}

	function scheduleUpdate() {
		clearTimeout(timer);
		timer = setTimeout(function () {
			var $form = $('.woocommerce-cart-form');
			var $btn = $form.find('[name="update_cart"]');
			if (!$btn.length) { return; }
			$form.addClass('is-updating');
			$btn.prop('disabled', false).attr('aria-disabled', 'false').trigger('click');
		}, 600);
	}

	cleanup();

	$(document.body)
		.on('change input', '.woocommerce-cart-form .product-quantity input.qty', function () {
			var v = parseFloat(this.value);
			if (isNaN(v) || v < 0) { return; } // empty while typing
			scheduleUpdate();
		})
		.on('click', '.woocommerce-cart-form .product-quantity .increase, .woocommerce-cart-form .product-quantity .decrease', function () {
			scheduleUpdate();
		})
		.on('keydown', '.woocommerce-cart-form .product-quantity input.qty', function (e) {
			// Enter in a quantity field: update now instead of applying a coupon.
			if (e.key === 'Enter') {
				e.preventDefault();
				clearTimeout(timer);
				timer = null;
				scheduleUpdate();
			}
		})
		.on('updated_wc_div updated_cart_totals', function () {
			$('.woocommerce-cart-form').removeClass('is-updating');
			cleanup();
		});
});
