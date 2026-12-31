<?php
/**
 * Result count, in Slovak (heba-medizin).
 *
 * The standard WooCommerce strings stayed in English on the site, so the text is set here.
 * Wording avoids Slovak plural forms. Keeps Medizin's toolbar-left column wrapper,
 * otherwise the sort dropdown is not pushed to the right edge of the content.
 *
 * @package WooCommerce\Templates
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="shop-actions-toolbar-left col-md-6">
<p class="woocommerce-result-count" <?php echo ( empty( $orderedby ) || 1 === intval( $total ) ) ? '' : 'role="alert" aria-relevant="all" data-is-sorted-by="true"'; ?>>
	<?php
	// phpcs:disable WordPress.Security
	if ( 1 === intval( $total ) ) {
		echo 'Zobrazený 1 produkt';
	} elseif ( $total <= $per_page || -1 === $per_page ) {
		printf( 'Počet produktov: %d', $total );
	} else {
		$first = ( $per_page * $current ) - $per_page + 1;
		$last  = min( $total, $per_page * $current );
		// Na mobile je počet v jednom riadku so zoradením, preto krátka verzia (CSS prepína).
		printf( '<span class="heba-count-full">Zobrazené %1$d&ndash;%2$d z %3$d produktov</span><span class="heba-count-short" aria-hidden="true">%3$d produktov</span>', $first, $last, $total );
	}
	// phpcs:enable WordPress.Security
	?>
</p>
</div>
