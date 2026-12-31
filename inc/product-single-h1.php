<?php
/**
 * Product detail: keep exactly one H1 (the product title).
 *
 * Some product descriptions (supplier / hand-made HTML banners) contain their
 * own <h1>. On output we demote those headings to <h2>, keeping all attributes
 * and inline styles, so the look stays the same. Product data in the DB is not
 * changed.
 *
 * @since 1.12.8
 */

defined( 'ABSPATH' ) || exit;

/**
 * Replace <h1 ...>...</h1> with <h2 ...>...</h2>.
 *
 * @param string $html HTML.
 * @return string
 */
function heba_demote_h1( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<h1' ) ) {
		return $html;
	}
	$html = preg_replace( '/<h1(\s[^>]*)?>/i', '<h2$1>', $html );
	return preg_replace( '/<\/h1\s*>/i', '</h2>', $html );
}

/**
 * Description tab and other the_content output on product detail.
 *
 * @param string $content Content.
 * @return string
 */
function heba_product_content_no_h1( $content ) {
	if ( ! is_singular( 'product' ) ) {
		return $content;
	}
	return heba_demote_h1( $content );
}
add_filter( 'the_content', 'heba_product_content_no_h1', 20 );
add_filter( 'woocommerce_short_description', 'heba_product_content_no_h1', 20 );
