<?php
/**
 * Active filters block of the parent theme Medizin (.medizin-active-filters) on category pages.
 *
 * Medizin lists the current category itself as an active filter ("Kategória: Kompresy a gázy"),
 * even when the customer filtered nothing. Its remove link and "Zrušiť všetky" both go to /obchod/,
 * so the customer is thrown out of the category instead of only losing the price/stock filter.
 *
 * On product category pages this:
 * - removes the category chip,
 * - removes the whole block when no other filter is left,
 * - points "Zrušiť všetky" back to the current category (without filters).
 *
 * Works on the rendered HTML because the parent template has no filter for it.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cleans the active filters block in a category page's HTML.
 *
 * @param string $html     Page HTML.
 * @param string $term_url URL of the current category.
 */
function heba_clean_category_active_filters( $html, $term_url ) {
	if ( false === strpos( $html, 'medizin-active-filters' ) ) {
		return $html;
	}
	$block_re = '#<div class="medizin-active-filters[^"]*"[^>]*>.*?</ul>\s*<a[^>]*class="active-filters-clear"[^>]*>.*?</a>\s*</div>\s*</div>#s';
	return preg_replace_callback( $block_re, function ( $m ) use ( $term_url ) {
		$block = preg_replace( '#<li class="active-filter active-filter--product_cat">.*?</li>#s', '', $m[0] );
		if ( false === strpos( $block, '<li class="active-filter ' ) ) {
			return '';
		}
		return preg_replace(
			'#href="[^"]*"(\s+class="active-filters-clear")#',
			'href="' . esc_url( $term_url ) . '"$1',
			$block
		);
	}, $html, 1 );
}

add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || ! is_product_category() ) {
		return;
	}
	$term_url = get_term_link( get_queried_object() );
	if ( is_wp_error( $term_url ) ) {
		return;
	}
	ob_start( function ( $html ) use ( $term_url ) {
		return heba_clean_category_active_filters( $html, $term_url );
	} );
}, 2 );
