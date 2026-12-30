/**
 * Checkout UX events for GA4 (heba-medizin).
 *
 * All steps of the multistep checkout share one URL, so page views can't show where people leave.
 * These events can. Names are snake_case without diacritics (GA4 limit: 40 characters).
 * Parameters carry no personal data: only step numbers, field names and method ids, never values.
 *
 * Events:
 *   checkout_step_view        step_number, step_name               a step is shown (also step 1 on load)
 *   checkout_step_complete    step_number, step_name               "Ďalej" moved the customer forward
 *   checkout_step_back        step_number, step_name               the customer went back (from step)
 *   checkout_validation_error step_number, step_name, field_name, error_type   a field blocked "Ďalej"
 *   checkout_shipping_select  shipping_method                      the customer changed shipping
 *   checkout_payment_select   payment_method                       the customer changed payment
 *   checkout_coupon_open                                           "Máte kupón?" opened
 *   checkout_coupon_result    coupon_result (success|error)        coupon applied or refused
 *   checkout_help_click       step_number, help_type (phone|email) phone or e-mail link clicked
 *   checkout_login_open                                            "Kliknite sem pre prihlásenie" opened
 *   checkout_order_click      payment_method                       "Objednať s povinnosťou platby" clicked
 *   checkout_order_error      error_count, field_name              WooCommerce refused the order
 *
 * Purchase itself is sent by Pixel Manager (purchase), not here.
 * Events go through window.gtag loaded by Pixel Manager, so consent handling stays the same as for
 * the rest of GA4 (Consent Mode). Without gtag nothing is sent.
 */
(function ($) {
	'use strict';

	var cfg = window.hebaCheckoutTracking || {};
	var debug = /[?&]heba_debug_events=1/.test(window.location.search);

	function send(name, params) {
		params = params || {};
		if (cfg.measurementId) {
			params.send_to = cfg.measurementId;
		}
		if (debug && window.console) {
			window.console.log('[heba event]', name, params);
		}
		if (typeof window.gtag === 'function') {
			window.gtag('event', name, params);
		}
	}

	// --- Steps ----------------------------------------------------------------------------------

	function stepInfo(index) {
		var $tab = $('#step-' + index);
		return {
			step_number: index + 1,
			step_name: String($tab.data('step_name') || ('krok_' + (index + 1))).toLowerCase()
		};
	}

	function activeIndex() {
		var $active = $('#thwmsc-tabs a.active, #thwmsc-tabs .active a').first();
		var n = parseInt($active.data('step'), 10);
		return isNaN(n) ? current : n;
	}

	var current = 0;
	var seen = {};

	function view(index) {
		var key = 'v' + index;
		var info = stepInfo(index);
		// Count each view, but mark a repeated one so funnels can use the first view only.
		info.repeat_view = seen[key] ? 1 : 0;
		seen[key] = true;
		send('checkout_step_view', info);
	}

	$(document.body).on('step_jumped', function (e, stepNumber) {
		var to = parseInt(stepNumber, 10);
		if (isNaN(to) || to === current) {
			return;
		}
		if (to > current) {
			send('checkout_step_complete', stepInfo(current));
		} else {
			send('checkout_step_back', stepInfo(current));
		}
		current = to;
		view(to);
	});

	// --- Validation errors on "Ďalej" -----------------------------------------------------------

	function errorType($row) {
		var $input = $row.find('input, select, textarea').first();
		var val = $.trim($input.val() || '');
		if (val === '') {
			return 'empty';
		}
		if ($row.hasClass('woocommerce-invalid-email')) {
			return 'email_format';
		}
		if ($row.hasClass('woocommerce-invalid-phone')) {
			return 'phone_format';
		}
		return 'invalid';
	}

	function reportInvalid(index) {
		var $panel = $('#thwmsc-tab-panel-' + index);
		if (!$panel.length) {
			$panel = $('form.checkout');
		}
		var sent = 0;
		$panel.find('.form-row.woocommerce-invalid:visible, .form-row.woocommerce-invalid-required-field:visible').each(function () {
			if (sent >= 10) {
				return false;
			}
			var $row = $(this);
			var name = $row.find('input, select, textarea').first().attr('name') || $row.attr('id') || 'unknown';
			var p = stepInfo(index);
			p.field_name = String(name).replace(/_field$/, '');
			p.error_type = errorType($row);
			send('checkout_validation_error', p);
			sent++;
		});
	}

	// Capture phase so the step index is read before the plugin changes it.
	document.addEventListener('click', function (e) {
		var btn = e.target.closest && e.target.closest('#action-next');
		if (!btn) {
			return;
		}
		var from = activeIndex();
		current = from;
		pendingFrom = from;
		// Validation is AJAX in the plugin (thwmsc_step_validation): report after it answers.
		// Fallback for a slow or missing response: check once after 6 s.
		clearTimeout(pendingTimer);
		pendingTimer = setTimeout(function () { settle(); }, 6000);
	}, true);

	var pendingFrom = null;
	var pendingTimer = null;

	function settle() {
		if (pendingFrom === null) {
			return;
		}
		var from = pendingFrom;
		pendingFrom = null;
		clearTimeout(pendingTimer);
		if (activeIndex() === from) {
			reportInvalid(from);
		}
	}

	$(document).ajaxComplete(function (e, xhr, settings) {
		if (pendingFrom === null) {
			return;
		}
		var data = settings && typeof settings.data === 'string' ? settings.data : '';
		if (data.indexOf('thwmsc_step_validation') === -1) {
			return;
		}
		// Let the plugin mark the fields and switch the step first.
		setTimeout(settle, 400);
	});

	// --- Shipping and payment choices (only real clicks, not the default selection) ---------------

	$(document.body).on('change', 'input[name^="shipping_method"]', function (e) {
		if (!e.originalEvent) {
			return;
		}
		send('checkout_shipping_select', { shipping_method: String(this.value).split(':')[0] });
	});

	$(document.body).on('change', 'input[name="payment_method"]', function (e) {
		if (!e.originalEvent) {
			return;
		}
		send('checkout_payment_select', { payment_method: String(this.value) });
	});

	// --- Coupon, login, help ---------------------------------------------------------------------

	$(document.body).on('click', '.showcoupon', function () {
		send('checkout_coupon_open');
	});
	$(document.body).on('applied_coupon_in_checkout', function () {
		var ok = !$('.woocommerce-error:visible, .thwmsc-notices .woocommerce-error').length;
		send('checkout_coupon_result', { coupon_result: ok ? 'success' : 'error' });
	});
	$(document.body).on('click', '.showlogin', function () {
		send('checkout_login_open');
	});
	$(document.body).on('click', 'a[href^="tel:"], a[href^="mailto:"]', function () {
		send('checkout_help_click', {
			step_number: activeIndex() + 1,
			help_type: /^tel:/.test(this.getAttribute('href')) ? 'phone' : 'email'
		});
	});

	// --- Order button ----------------------------------------------------------------------------

	$(document.body).on('click', '#place_order', function () {
		send('checkout_order_click', {
			payment_method: String($('input[name="payment_method"]:checked').val() || 'none')
		});
	});

	$(document.body).on('checkout_error', function () {
		var $items = $('.woocommerce-error li');
		var first = $items.filter('[data-id]').first().data('id');
		send('checkout_order_error', {
			error_count: $items.length || 1,
			field_name: first ? String(first) : 'general'
		});
	});

	// --- First step ------------------------------------------------------------------------------

	$(function () {
		current = activeIndex() || 0;
		view(current);
	});
})(jQuery);
