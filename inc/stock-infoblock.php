<?php
/**
 * Infoblok o dostupnosti na stránke produktu.
 *
 * Nahrádza natívny WooCommerce výpis skladu (p.stock) na stránke produktu
 * kartičkou nad tlačidlom „Pridať do košíka“. Texty sú tie, ktoré téma
 * používala doteraz pod tlačidlom (single-product/meta.php).
 *
 * Funguje aj pre varianty: WooCommerce skladá availability_html variácie
 * cez wc_get_stock_html(), takže tento filter pokryje obe cesty.
 *
 * Návrh: Figma „Heba – Infoblok dostupnosti“, variant B.
 *
 * @package Heba
 */

defined( 'ABSPATH' ) || exit;

/**
 * Texty pre jednotlivé stavy skladu. Prevzaté bez zmeny z pôvodnej šablóny.
 *
 * @return array<string, array{type:string, icon:string, title:string, note:bool, shipping:bool}>
 */
function heba_stock_infoblock_states() {
	$states = array(
		'instock'          => array(
			'type'     => 'instock',
			'icon'     => 'fa-check',
			'title'    => 'Termín dodania 1 - 3 dní.',
			'note'     => true,
			'shipping' => true,
		),
		'onbackorder'      => array(
			'type'     => 'backorder',
			'icon'     => 'fa-clock',
			'title'    => 'Na objednávku 3 - 7 dní.',
			'note'     => true,
			'shipping' => true,
		),
		'delayed_shipment' => array(
			'type'     => 'backorder',
			'icon'     => 'fa-clock',
			'title'    => 'Na objednávku do 14 dní.',
			'note'     => true,
			'shipping' => true,
		),
		'outofstock'       => array(
			'type'     => 'outofstock',
			'icon'     => 'fa-times',
			'title'    => 'Nie je na sklade.',
			'note'     => false,
			'shipping' => false,
		),
	);

	return apply_filters( 'heba_stock_infoblock_states', $states );
}

/**
 * Riadok o doprave. Heba používa iba kuriéra GLS; ceny sú vrátane DPH.
 * Pri zmene cenníka ich treba zmeniť tu (alebo cez filter).
 *
 * @return string
 */
function heba_stock_infoblock_shipping_text() {
	return apply_filters( 'heba_stock_infoblock_shipping_text', 'Kuriér GLS 4,00 € · dobierka +2,00 €' );
}

/**
 * Odkaz na najhlbšiu kategóriu produktu (pre „Pozrieť podobné produkty“).
 *
 * @param WC_Product $product Produkt alebo variácia.
 * @return string URL alebo prázdny reťazec.
 */
function heba_stock_infoblock_similar_url( $product ) {
	$product_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$terms      = get_the_terms( $product_id, 'product_cat' );

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}

	$best       = null;
	$best_depth = -1;
	foreach ( $terms as $term ) {
		if ( 'nezaradene' === $term->slug || 'uncategorized' === $term->slug ) {
			continue;
		}
		$depth = count( get_ancestors( $term->term_id, 'product_cat', 'taxonomy' ) );
		if ( $depth > $best_depth ) {
			$best       = $term;
			$best_depth = $depth;
		}
	}

	if ( ! $best ) {
		return '';
	}

	$url = get_term_link( $best );

	return is_wp_error( $url ) ? '' : $url;
}

/**
 * HTML infobloku pre daný produkt.
 *
 * @param WC_Product $product Produkt alebo variácia.
 * @return string
 */
function heba_stock_infoblock_html( $product ) {
	$states = heba_stock_infoblock_states();
	$status = $product->get_stock_status();
	$state  = isset( $states[ $status ] ) ? $states[ $status ] : $states['outofstock'];

	ob_start();
	?>
	<div class="heba-stock-info heba-stock-info--<?php echo esc_attr( $state['type'] ); ?>" data-stock-status="<?php echo esc_attr( $status ); ?>">
		<div class="heba-stock-info__head">
			<span class="heba-stock-info__icon" aria-hidden="true"><i class="fas <?php echo esc_attr( $state['icon'] ); ?>"></i></span>
			<div class="heba-stock-info__text">
				<div class="heba-stock-info__title"><?php echo esc_html( $state['title'] ); ?></div>
				<?php if ( $state['note'] ) : ?>
					<div class="heba-stock-info__note">V prípade výnimiek v doprave Vás budeme kontaktovať e-mailom.</div>
				<?php endif; ?>
			</div>
		</div>
		<?php if ( $state['shipping'] ) : ?>
			<div class="heba-stock-info__row">
				<span class="heba-stock-info__row-icon" aria-hidden="true"><i class="fas fa-truck"></i></span>
				<span><?php echo esc_html( heba_stock_infoblock_shipping_text() ); ?></span>
			</div>
		<?php endif; ?>
		<?php
		if ( 'outofstock' === $state['type'] ) :
			$similar = heba_stock_infoblock_similar_url( $product );
			if ( $similar ) :
				?>
				<a class="heba-stock-info__similar" href="<?php echo esc_url( $similar ); ?>">Pozrieť podobné produkty</a>
				<?php
			endif;
		endif;
		?>
	</div>
	<?php

	return trim( ob_get_clean() );
}

/**
 * Je to hlavný produkt stránky produktu (alebo jeho variácia)?
 *
 * @param WC_Product $product Produkt.
 * @return bool
 */
function heba_stock_infoblock_is_main_product( $product ) {
	if ( ! function_exists( 'is_product' ) || ! $product instanceof WC_Product ) {
		return false;
	}

	$main_id = get_queried_object_id();

	// AJAX načítanie variácií (wc_ajax=get_variation) nemá queried object.
	if ( wp_doing_ajax() || ( defined( 'WC_DOING_AJAX' ) && WC_DOING_AJAX ) ) {
		return $product->is_type( 'variation' );
	}

	if ( ! is_product() || ! $main_id ) {
		return false;
	}

	return (int) $product->get_id() === (int) $main_id || (int) $product->get_parent_id() === (int) $main_id;
}

add_filter(
	'woocommerce_get_stock_html',
	function ( $html, $product ) {
		static $rendered = array();

		if ( ! heba_stock_infoblock_is_main_product( $product ) || $product->is_type( 'variable' ) ) {
			return $html;
		}

		// Variácie: HTML ide do JSON-u data-product_variations a zobrazí sa iba cez
		// šablónu variácie. Niektoré pluginy (swatches) volajú get_available_variations()
		// viackrát, takže tu nededuplikujeme.
		if ( $product->is_type( 'variation' ) ) {
			return heba_stock_infoblock_html( $product );
		}

		// Medizin vypisuje sklad druhýkrát vedľa poľa množstva (quantity wrapper).
		// Infoblok chceme raz: prvé volanie (nad formulárom) ho dostane, ďalšie nič.
		$id = $product->get_id();
		if ( isset( $rendered[ $id ] ) ) {
			return '';
		}
		$rendered[ $id ] = true;

		return heba_stock_infoblock_html( $product );
	},
	20,
	2
);
