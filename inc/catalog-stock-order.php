<?php
/**
 * Katalóg: produkty skladom navrchu, potom poradie, ktoré si zákazník vybral.
 *
 * Nahrádza pôvodný snippet (woocommerce_get_catalog_ordering_args → meta_key _stock_status),
 * ktorý radil cez tabuľku postmeta bez indexu (kategória ~0,9 s na jeden SQL dopyt)
 * a zároveň prepisoval zvolené radenie (napr. „najnovšie“ radilo len podľa skladu).
 *
 * Stav skladu berie z indexovanej tabuľky wc_product_meta_lookup (~0,04 s).
 * instock < onbackorder < outofstock, takže ASC dá skladom → na objednávku → vypredané.
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'posts_clauses', 'heba_catalog_stock_first_clauses', 9999, 2 );

/**
 * @param array    $clauses Časti SQL dopytu.
 * @param WP_Query $query   Dopyt.
 * @return array
 */
function heba_catalog_stock_first_clauses( $clauses, $query ) {
	if ( is_admin() || ! $query->is_main_query() || 'product_query' !== $query->get( 'wc_query' ) ) {
		return $clauses;
	}

	global $wpdb;
	$lookup = $wpdb->prefix . 'wc_product_meta_lookup';

	if ( false === strpos( $clauses['join'], 'heba_stock' ) ) {
		$clauses['join'] .= " LEFT JOIN {$lookup} heba_stock ON {$wpdb->posts}.ID = heba_stock.product_id ";
	}

	$orderby            = trim( (string) $clauses['orderby'] );
	$clauses['orderby'] = 'heba_stock.stock_status ASC' . ( '' !== $orderby ? ', ' . $orderby : '' );

	return $clauses;
}
