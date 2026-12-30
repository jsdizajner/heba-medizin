/**
 * Checkout redesign (heba-medizin, inc/checkout-steps.php).
 *
 * - body class heba-co-step-N for the summary texts that differ in step 1 ("v ďalšom kroku").
 * - Button texts per step, mobile "Krok X z 3" header.
 * - Summary toggle on mobile (state kept when WooCommerce re-renders the summary).
 * - Coupon in the summary: AJAX apply / remove like WooCommerce's own checkout coupon form.
 * - Step 3 review card filled from the form, "Zmeniť" jumps back to the step.
 * - Shipping card description "Na adresu …" from the address in step 1.
 */
(function ($) {
	'use strict';

	var cfg = window.hebaCheckout || {};
	var params = window.wc_checkout_params || {};
	var summaryOpen = false;
	var couponOpen = false;
	var couponMsg = null; // { text, ok }

	function activeStep() {
		var n = parseInt($('#thwmsc-tabs a.active').first().data('step'), 10);
		return isNaN(n) ? 0 : n;
	}

	function stepCount() {
		return $('#thwmsc-tabs li.thwmsc-tab').length || 3;
	}

	function val(id) {
		return $.trim($('#' + id).val() || '');
	}

	function shipTo() {
		return $('#ship-to-different-address-checkbox').is(':checked') ? 'shipping' : 'billing';
	}

	// --- Step state -------------------------------------------------------------------------------

	function applyStep(step) {
		var $body = $(document.body);
		$body.removeClass(function (i, cls) {
			return (cls.match(/(^|\s)heba-co-step-\d+/g) || []).join(' ');
		}).addClass('heba-co-step-' + step);

		var next = (cfg.next || [])[step];
		var prev = (cfg.prev || [])[step];
		if (next) {
			$('#action-next').text(next);
		}
		$('#action-prev').text(prev ? '← ' + prev : '').toggleClass('heba-co-hidden', !prev);

		var $label = $('#step-' + step + ' .thwmsc-tab-label').clone();
		$label.find('.thwmsc-index, .dashicons').remove();
		var title = $.trim($label.text());
		var $m = $('.heba-co-mobile-step');
		$m.find('.heba-co-mobile-step__count').text(String(cfg.step || 'Krok %1$d z %2$d').replace('%1$d', step + 1).replace('%2$d', stepCount()));
		$m.find('.heba-co-mobile-step__title').text(title);
		$m.find('.heba-co-mobile-step__bar span').each(function (i) {
			$(this).toggleClass('is-done', i < step).toggleClass('is-active', i === step);
		});

		if (step === 1) {
			fillShippingDescription();
		}
		if (step === stepCount() - 1) {
			fillReview();
		}
	}

	function buildMobileHeader() {
		if ($('.heba-co-mobile-step').length || !$('#thwmsc-tabs').length) {
			return;
		}
		var bars = '';
		for (var i = 0; i < stepCount(); i++) {
			bars += '<span></span>';
		}
		$('#thwmsc-tabs').before(
			'<div class="heba-co-mobile-step" aria-hidden="true">' +
				'<p class="heba-co-mobile-step__count"></p>' +
				'<p class="heba-co-mobile-step__title"></p>' +
				'<div class="heba-co-mobile-step__bar">' + bars + '</div>' +
			'</div>'
		);
	}

	// --- Texts built from the form ------------------------------------------------------------------

	function addressLine(prefix) {
		var name = [val(prefix + '_first_name'), val(prefix + '_last_name')].join(' ').trim();
		var company = val(prefix + '_company');
		var street = [val(prefix + '_address_1'), val(prefix + '_address_2')].filter(Boolean).join(' ');
		var city = [val(prefix + '_postcode'), val(prefix + '_city')].filter(Boolean).join(' ');
		return [name, company, street, city].filter(Boolean).join(', ');
	}

	function fillShippingDescription() {
		var p = shipTo();
		var street = val(p + '_address_1');
		var city = val(p + '_city');
		if (!street) {
			return;
		}
		$('[data-heba-desc="flat_rate"]').each(function () {
			if (/parcel/i.test($(this).closest('.heba-co-opt').find('.heba-co-opt__title').text())) {
				return;
			}
			$(this).text('Na adresu ' + [street, city].filter(Boolean).join(', '));
		});
	}

	function optionText($input) {
		if (!$input.length) {
			return '';
		}
		var $opt = $('label[for="' + $input.attr('id') + '"] .heba-co-opt');
		var title = $.trim($opt.find('.heba-co-opt__title').first().text());
		var price = $.trim($opt.find('.heba-co-price').first().text());
		return price ? title + ' (' + price + ')' : title;
	}

	function fillReview() {
		$('[data-heba-review="address"]').text(addressLine(shipTo()));
		$('[data-heba-review="contact"]').text([val('billing_phone'), val('billing_email')].filter(Boolean).join(' · '));

		var $ship = $('input.shipping_method:checked');
		if (!$ship.length) {
			$ship = $('input.shipping_method[type="hidden"]');
		}
		var methods = [optionText($ship), optionText($('input[name="payment_method"]:checked'))].filter(Boolean);
		$('[data-heba-review="methods"]').text(methods.join(' · '));
	}

	// --- Summary + coupon -----------------------------------------------------------------------------

	function restoreSummaryState() {
		var $s = $('.heba-co-summary');
		$s.toggleClass('is-open', summaryOpen);
		$s.find('.heba-co-summary__toggle').attr('aria-expanded', summaryOpen ? 'true' : 'false');

		var $panel = $s.find('.heba-co-coupon__panel');
		$panel.prop('hidden', !couponOpen);
		$s.find('.heba-co-coupon__toggle').attr('aria-expanded', couponOpen ? 'true' : 'false');
		if (couponMsg) {
			$panel.find('.heba-co-coupon__msg').text(couponMsg.text).toggleClass('is-error', !couponMsg.ok).toggleClass('is-ok', couponMsg.ok);
		}
	}

	function noticeText(html) {
		var $tmp = $('<div>').html(html || '');
		return $.trim($tmp.text().replace(/\s+/g, ' '));
	}

	function couponRequest(endpoint, data, done) {
		var $s = $('.heba-co-summary');
		$s.addClass('is-busy');
		$.ajax({
			type: 'POST',
			url: String(params.wc_ajax_url || '').replace('%%endpoint%%', endpoint),
			data: data,
			dataType: 'html'
		}).done(function (html) {
			var ok = !/woocommerce-error/.test(html || '');
			couponMsg = { text: noticeText(html), ok: ok };
			done(ok);
			$(document.body).trigger('update_checkout', { update_shipping_method: false });
		}).always(function () {
			$s.removeClass('is-busy');
			restoreSummaryState();
		});
	}

	$(document.body).on('click', '.heba-co-summary__toggle', function () {
		summaryOpen = !summaryOpen;
		restoreSummaryState();
	});

	$(document.body).on('click', '.heba-co-coupon__toggle', function () {
		couponOpen = !couponOpen;
		couponMsg = null;
		restoreSummaryState();
		if (couponOpen) {
			$('#heba-co-coupon-code').trigger('focus');
		}
	});

	function applyCoupon() {
		var code = $.trim($('#heba-co-coupon-code').val() || '');
		if (!code) {
			couponMsg = { text: cfg.empty || '', ok: false };
			restoreSummaryState();
			return;
		}
		couponRequest('apply_coupon', { security: params.apply_coupon_nonce, coupon_code: code }, function (ok) {
			if (ok) {
				couponOpen = false;
				$(document.body).trigger('applied_coupon_in_checkout', [code]);
			}
		});
	}

	$(document.body).on('click', '.heba-co-coupon__apply', applyCoupon);
	$(document.body).on('keydown', '#heba-co-coupon-code', function (e) {
		if (13 === e.which) {
			e.preventDefault(); // Enter must not submit the whole checkout.
			applyCoupon();
		}
	});
	$(document.body).on('click', '.heba-co-coupon__remove', function () {
		var code = String($(this).data('coupon') || '');
		couponRequest('remove_coupon', { security: params.remove_coupon_nonce, coupon: code }, function () {
			$(document.body).trigger('removed_coupon_in_checkout', [code]);
		});
	});

	// --- "Zmeniť" in the review card ------------------------------------------------------------------

	$(document.body).on('click', '[data-heba-goto]', function () {
		var to = parseInt($(this).data('heba-goto'), 10);
		if (!isNaN(to) && typeof window.thwmscJumpToStep === 'function') {
			window.thwmscJumpToStep(to, false);
			$('html, body').animate({ scrollTop: Math.max(0, $('#thwmsc_wrapper').offset().top - 100) }, 300);
		}
	});

	// --- Selected card (class instead of :has() for older iPads) -------------------------------------

	function markSelected() {
		$('#shipping_method > li, ul.wc_payment_methods > li').each(function () {
			$(this).toggleClass('is-selected', $(this).find('> input:checked, > .payment_title > input:checked').length > 0);
		});
	}

	function markSelectedSoon() {
		setTimeout(markSelected, 0);
		setTimeout(markSelected, 300);
	}

	$(document.body).on('change click', 'input.shipping_method, input[name="payment_method"]', markSelectedSoon);
	$(document.body).on('updated_checkout payment_method_selected', markSelectedSoon);

	// --- Wiring ------------------------------------------------------------------------------------------

	$(document.body).on('step_jumped', function (e, step) {
		applyStep(parseInt(step, 10) || 0);
	});

	$(document.body).on('updated_checkout', function () {
		restoreSummaryState();
		var step = activeStep();
		if (step === stepCount() - 1) {
			fillReview();
		}
	});

	$(document.body).on('change', 'input[name="payment_method"], input.shipping_method, #ship-to-different-address-checkbox', function () {
		if (activeStep() === stepCount() - 1) {
			fillReview();
		}
	});

	$(function () {
		buildMobileHeader();
		applyStep(activeStep());
		restoreSummaryState();
		markSelected();
	});
})(jQuery);
