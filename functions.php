<?php
defined( 'ABSPATH' ) || exit;

$HEBA_THEME_VERSION = \HEBA_CORE\HEBA_CORE::get_theme_info('Version');

/**
 * Load Composer
 */
require __DIR__ . '/vendor/autoload.php';

/**
 * Category mega menu (desktop primary menu)
 */
require __DIR__ . '/inc/mega-menu.php';

/**
 * Checkout: read-only shipping card in order review, clickable shipping cards
 */
require __DIR__ . '/inc/checkout-shipping.php';

/**
 * Checkout: phone validation without a dead "Ďalej" button, order total above the order button
 */
require __DIR__ . '/inc/checkout-ux.php';
require __DIR__ . '/inc/checkout-steps.php';

/**
 * Slovak fallbacks for untranslated WooCommerce / FiboSearch strings
 */
require __DIR__ . '/inc/translations.php';

/**
 * Category pages: drop the current category from Medizin's active filters block
 */
require __DIR__ . '/inc/active-filters.php';

/**
 * Accessibility: skip link, product image alt fallback, names for icon-only controls
 */
require __DIR__ . '/inc/accessibility.php';

/**
 * Product page: stock infoblock above the add-to-cart button
 */
require __DIR__ . '/inc/stock-infoblock.php';

/**
 * Product page: "photos are illustrative" notice under the gallery
 */
require __DIR__ . '/inc/photo-notice.php';

/**
 * Mobile header: cart count in the bottom navigation (layout in style.css "MOBILE HEADER")
 */
require __DIR__ . '/inc/mobile-header.php';

/**
 * Katalóg: skladom navrchu cez indexovanú tabuľku wc_product_meta_lookup (rýchlejšie ako postmeta)
 */
require __DIR__ . '/inc/catalog-stock-order.php';

/**
 * Texty kategórií (SEO): úvod nad produktmi, pole „Text pod produktmi“, skrátený úvod na mobile
 */
require __DIR__ . '/inc/category-seo-text.php';
require __DIR__ . '/inc/product-single-h1.php';

/**
 * Medizin_Woo::enqueue_wc_cart_fragments() calls WC()->cart->is_empty() without a null check.
 * On requests where WooCommerce has not loaded the cart (seen on 404 pages) that is a fatal error.
 * Load the cart before the theme's callback runs.
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'WC' ) && function_exists( 'wc_load_cart' ) && null === WC()->cart && ! is_admin() ) {
		wc_load_cart();
	}
}, 0 );

/**
 * Initiate Update Checker
 */
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$myUpdateChecker = PucFactory::buildUpdateChecker(
	'https://github.com/jsdizajner/heba-medizin',
	__FILE__,
	'heba-medizin'
);

//Set the branch that contains the stable release.
$myUpdateChecker->setBranch('main');

/**
 * Enqueue child scripts
 */
if ( ! function_exists( 'heba_enqueue_scripts' ) ) {
	function heba_enqueue_scripts() {
		// wp_enqueue_scripts passes no arguments, so the version must be resolved here.
		// filemtime changes on every deploy, so browsers never keep a stale style.css.
		$version = filemtime( get_stylesheet_directory() . '/style.css' );
		wp_enqueue_style( 'heba-style', get_stylesheet_directory_uri() . '/style.css', array(), $version );
		// Form system for every WooCommerce form (checkout, Môj účet, withdrawal), 1.11.18.
		if ( function_exists( 'is_woocommerce' ) && ( is_checkout() || is_account_page() || is_cart() ) ) {
			$forms = get_stylesheet_directory() . '/assets/forms.css';
			wp_enqueue_style( 'heba-forms', get_stylesheet_directory_uri() . '/assets/forms.css', array( 'heba-style' ), filemtime( $forms ) );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'heba_enqueue_scripts', 15 );

// Withdrawal form attachment for the "Completed order" e-mail lives in heba-core (1.6.7.026+).


/**
 * @snippet Load ADC Title before WooCommerce Title
 */
//add_filter( 'the_title', 'load_adc_title_first', 10, 2 );
function load_adc_title_first( $title, $id = null ) {
	$post = get_post($id);
	if ($post->post_type == 'product' and get_post_meta($id,'_importer_supplier', true) == 'Medart' ) {
		return \HEBA_CORE\HEBA_CORE::get_adc_product_name($id);
	}
	return $title;
}

/**
 * Maybe display payment link if payment method is online payment
 * 
 * Create a payment Link
 */

add_action('woocommerce_email_after_order_table', 'display_payment_link', 20, 4);
function display_payment_link($order, $sent_to_admin, $plain_text, $email)
{
	if ($email->id == 'customer_invoice' || $email->id == 'new_order' || $email->id == 'customer_on_hold_order' || $email->id == 'payment_notification' ) {

        if ( in_array( $order->get_payment_method(), [ 'tb_tatrapay', 'tb_cardpay', 'besteron' ] ) ) {
            // mk-payment-link works for all payments above
            // plugin "Payment Link" required
            $params = [$order->get_id(), $order->get_payment_method()];
		    $params[] = sha1(implode($params) . $order->get_order_key());
		    $link = add_query_arg('mk-payment-link', implode(',', $params), home_url());

        } /* elseif ( $order->get_payment_method() == 'besteron' ) {
            // This is other option for besteron
            $link = $order->get_checkout_payment_url();

        } */

        
		if ( ! empty($link) ) {
            
            // Print PAY button
			print_r('
                <table style="font-family:arial,helvetica,sans-serif;margin-bottom:20px;margin-top:20px" role="presentation" cellpadding="0" cellspacing="0" width="100%" border="0">
                <tbody>
                    <tr>
                    <td style="overflow-wrap:break-word;word-break:break-word;padding:10px;font-family:arial,helvetica,sans-serif;" align="left">

                    <div align="center">
                    <span style="display:block;padding:10px 20px;line-height:120%;line-height: 16.8px;">V prípade, že ste objednávku nezaplatili, kliknite na tlačítko nižšie: <br></span>
                    <!--[if mso]><table width="100%" cellpadding="0" cellspacing="0" border="0" style="border-spacing: 0; border-collapse: collapse; mso-table-lspace:0pt; mso-table-rspace:0pt;font-family:arial,helvetica,sans-serif;"><tr><td style="font-family:arial,helvetica,sans-serif;" align="center"><v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="#" style="height:36px; v-text-anchor:middle; width:162px;" arcsize="11%" stroke="f" fillcolor="#4bcfad"><w:anchorlock/><center style="color:#FFFFFF;font-family:arial,helvetica,sans-serif;"><![endif]-->
                        <a href="' . esc_attr($link) . '" target="_blank" style="box-sizing: border-box;display: inline-block;font-family:arial,helvetica,sans-serif;text-decoration: none;-webkit-text-size-adjust: none;text-align: center;color: #FFFFFF; background-color: #4bcfad; border-radius: 4px; -webkit-border-radius: 4px; -moz-border-radius: 4px; width:auto; max-width:100%; overflow-wrap: break-word; word-break: break-word; word-wrap:break-word; mso-border-alt: none;">
                        <span style="display:block;padding:10px 20px;line-height:120%;"><span style="font-size: 14px; line-height: 16.8px;">Odkaz na platbu</span></span>
                        </a>
                    <!--[if mso]></center></v:roundrect></td></tr></table><![endif]-->
                    </div>

                    </td>
                    </tr>
                </tbody>
                </table>
            ');
		}
	}
}



 add_action('wp_enqueue_scripts', function () {wp_enqueue_script('wc-add-to-cart-variation');});


// Splide (homepage slider) is used only by front-page.php, so load it only there.
// The ?ver= is the file's modification time, so browsers may cache these files long-term
// and still pick up a changed file immediately.
add_action('heba_head_tag', function () {
    if ( ! is_front_page() ) {
        return;
    }
    $asset = static function ( $file ) {
        $path = get_stylesheet_directory() . '/assets/' . $file;
        $ver  = file_exists( $path ) ? filemtime( $path ) : '';
        return esc_url( get_stylesheet_directory_uri() . '/assets/' . $file . ( $ver ? '?ver=' . $ver : '' ) );
    };
    echo '<link href="' . $asset( 'splide.min.css' ) . '" rel="stylesheet">';
    echo '<script src="' . $asset( 'splide.min.js' ) . '"></script>';
    echo '<link href="' . $asset( 'heba.splide.css' ) . '" rel="stylesheet">';
});

use Carbon_Fields\Container;
use Carbon_Fields\Field;

Container::make( 'theme_options', __( 'Homepage Slider' ) )
    ->set_page_menu_title( 'Slider' )
    ->set_page_menu_position( 1 )
    ->add_fields( array(
        Field::make( 'complex', 'heba_crb_slider', __( 'Slider' ) )
            ->set_header_template( '
                    <% if (url) { %>
                        URL: <%- url %>
                    <% } %>
                ' )
            ->add_fields( array(
                Field::make( 'text', 'url', __( 'URL' ) ),
                Field::make( 'image', 'slider-image-desktop', __( 'Image' ) )
                    ->set_value_type( 'url' ),
                Field::make( 'image', 'slider-image-mobile', __( 'Image Mobile' ) )
                    ->set_value_type( 'url' ),
            ) ),

    ) );

// Phone validation moved to inc/checkout-ux.php (the old one kept "Ďalej" disabled for pre-filled numbers).


/**
 * @docs https://www.kathyisawesome.com/add-custom-meta-fields-to-woocommerce-variations/
 */
function heba_medizin_add_variation_data( $data, $product, $variation ) {
    $add = [
        'heba_medizin_ean'   => esc_html( $variation->get_global_unique_id() ),
        'heba_medizin_pcid'  => esc_html( $variation->get_meta("_importer_pcid", true) ),
    ];

    return array_merge( $data, $add );
}
add_filter( 'woocommerce_available_variation', 'heba_medizin_add_variation_data', 10, 3 );
/**
 * Cart (mobile): "Prejsť do pokladne" bar above the bottom navigation
 */
require __DIR__ . '/inc/cart-sticky-checkout.php';

/**
 * Cart page UX: summary, free-shipping progress, auto update, collapsed coupon (assets/cart.*)
 */
require __DIR__ . '/inc/cart-ux.php';
