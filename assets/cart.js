/**
 * Cart page (inc/cart-ux.php):
 * - quantity changes update the cart automatically (native WooCommerce "update_cart" AJAX)
 * - Medizin's coupon block is removed; the coupon field lives in the summary (cart-totals.php)
 */
jQuery(function ($) {
	var timer = null;
	var autoUpdated = false;

	function syncCount() {
		var n = parseInt($('.cart_totals').attr('data-count'), 10);
		if (isNaN(n)) { return; }
		var word = n === 1 ? 'položka' : (n >= 2 && n <= 4 ? 'položky' : 'položiek');
		$('.heba-cart-head__count').text(n + ' ' + word);
	}

	function cleanup() {
		// Only one #coupon_code may exist, WooCommerce's cart.js reads it by id.
		// After a re-render WooCommerce puts the coupon error next to the first #coupon_code
		// (Medizin's block), so move it to ours before removing Medizin's.
		var $old = $('.woocommerce-cart-form .cart-collaterals-wrap .coupon-wrap');
		var $err = $old.find('.coupon-error-notice');
		if ($err.length) {
			$('.heba-coupon').attr('open', true).find('.heba-coupon__form').append($err);
			$('.heba-coupon #coupon_code').addClass('has-error').attr('aria-invalid', 'true');
		}
		$old.remove();
	}

	function scheduleUpdate() {
		clearTimeout(timer);
		timer = setTimeout(function () {
			var $form = $('.woocommerce-cart-form');
			var $btn = $form.find('[name="update_cart"]');
			if (!$btn.length) { return; }
			$form.addClass('is-updating');
			autoUpdated = true;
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
		})
		.on('applied_coupon removed_coupon applied_coupon_in_cart removed_coupon_in_cart', function () {
			// The chip under the coupon field shows the result; no extra success box at the top.
			autoUpdated = true;
		})
		.on('updated_wc_div updated_cart_totals', syncCount)
		.on('updated_wc_div updated_cart_totals', function () {
			// "Košík aktualizovaný." / "Zľavový kód bol uplatnený." – the page itself shows the change.
			if (autoUpdated) {
				$('.woocommerce-notices-wrapper .woocommerce-message').filter(function () {
					return !$(this).find('a').length;
				}).remove();
				autoUpdated = false;
			}
		});
});
