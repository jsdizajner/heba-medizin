<?php
/**
 * Upozornenie „Fotografie sú ilustračné“ pod galériou na stránke produktu.
 *
 * Distribútori dodávajú fotky (aj generované), ktoré nevieme ovplyvniť,
 * preto je upozornenie na všetkých produktoch s fotkou.
 *
 * Medizin vypisuje galériu cez woocommerce_before_single_product_summary
 * (priorita 20) vo vnútri .woo-single-images, takže priorita 25 je hneď
 * pod galériou v tom istom stĺpci. Na mobile je tým pod fotkou, pred názvom.
 *
 * Návrh: Figma „Heba – Infoblok dostupnosti“, stránka „Ilustračné fotky“, variant A.
 *
 * @package Heba
 */

defined( 'ABSPATH' ) || exit;

/**
 * Text upozornenia. Jediné miesto, kde sa mení (alebo cez filter).
 *
 * @return string
 */
function heba_photo_notice_text() {
	return apply_filters(
		'heba_photo_notice_text',
		'Fotografie sú ilustračné. Vzhľad, farba alebo balenie sa môžu od dodaného produktu líšiť.'
	);
}

add_action(
	'woocommerce_before_single_product_summary',
	function () {
		global $product;

		if ( ! $product instanceof WC_Product ) {
			return;
		}

		// Bez fotky (zástupný obrázok WooCommerce) upozornenie nedáva zmysel.
		if ( ! $product->get_image_id() && ! $product->get_gallery_image_ids() ) {
			return;
		}

		$text = heba_photo_notice_text();
		if ( '' === $text ) {
			return;
		}
		?>
		<div class="heba-photo-notice">
			<svg class="heba-photo-notice__icon" aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="7.25" fill="none" stroke="currentColor" stroke-width="1.25"/><rect x="7.35" y="6.8" width="1.3" height="5" rx=".65" fill="currentColor"/><circle cx="8" cy="4.75" r=".85" fill="currentColor"/></svg>
			<div class="heba-photo-notice__text"><?php echo esc_html( $text ); ?></div>
		</div>
		<?php
	},
	25
);
