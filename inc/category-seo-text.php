<?php
/**
 * Texty kategórií pre SEO: úvod nad produktmi a dlhší text pod produktmi.
 *
 * - Úvod = štandardné pole „Popis“ kategórie (term description). Šablóna
 *   woocommerce/taxonomy-product_cat.php ho vypisuje hneď pod H1.
 *   Na mobile je skrátený na 2 riadky s tlačidlom „Viac“ (celý text ostáva v HTML).
 * - Text pod produktmi = nové pole kategórie (term meta heba_cat_bottom_text).
 *   Vypíše sa pod stránkovaním, iba na 1. strane kategórie. Prázdne pole = nič.
 *
 * Návrh: Figma „Heba – Infoblok dostupnosti“, stránka „Texty kategórií – SEO“
 * (desktop 30, mobil v2 41), schválené 2026-12-31.
 *
 * 1.12.9: bloky pre Prenájom pomôcok (stránka Figma „Prenájom pomôcok“) sú iba
 * HTML s triedami v poli „Text pod produktmi“ a štýly v style.css:
 * ol.heba-steps (kroky s ikonami), .heba-pay (Čo platíte), .heba-note (upozornenie),
 * .heba-contact-box (kontakt, nahrádza box „Neviete si vybrať?“).
 *
 * @package Heba
 */

defined( 'ABSPATH' ) || exit;

const HEBA_CAT_BOTTOM_TEXT_META = 'heba_cat_bottom_text';

/**
 * Text pod produktmi pre danú kategóriu (surový HTML z editora).
 *
 * @param int $term_id ID kategórie.
 * @return string
 */
function heba_cat_bottom_text( $term_id ) {
	return (string) get_term_meta( $term_id, HEBA_CAT_BOTTOM_TEXT_META, true );
}

/* -------------------------------------------------------------------------
 * Admin: pole pri kategórii
 * ---------------------------------------------------------------------- */

add_action(
	'product_cat_add_form_fields',
	function () {
		?>
		<div class="form-field term-heba-bottom-text-wrap">
			<label for="heba_cat_bottom_text">Text pod produktmi</label>
			<?php wp_nonce_field( 'heba_cat_bottom_text', 'heba_cat_bottom_text_nonce' ); ?>
			<textarea name="heba_cat_bottom_text" id="heba_cat_bottom_text" rows="8" cols="40"></textarea>
			<p>Dlhší text pre SEO (150 – 250 slov). Zobrazí sa pod zoznamom produktov, iba na 1. strane. Medzititulky dajte ako Nadpis 2.</p>
		</div>
		<?php
	}
);

add_action(
	'product_cat_edit_form_fields',
	function ( $term ) {
		?>
		<tr class="form-field term-heba-bottom-text-wrap">
			<th scope="row"><label for="heba_cat_bottom_text">Text pod produktmi</label></th>
			<td>
				<?php
				wp_nonce_field( 'heba_cat_bottom_text', 'heba_cat_bottom_text_nonce' );
				wp_editor(
					heba_cat_bottom_text( $term->term_id ),
					'heba_cat_bottom_text',
					array(
						'textarea_name' => 'heba_cat_bottom_text',
						'textarea_rows' => 12,
						'media_buttons' => false,
						'tinymce'       => array(
							'block_formats' => 'Odsek=p;Nadpis 2=h2;Nadpis 3=h3',
						),
					)
				);
				?>
				<p class="description">Dlhší text pre SEO (150 – 250 slov). Zobrazí sa pod zoznamom produktov, iba na 1. strane kategórie. Medzititulky dajte ako Nadpis 2. Prázdne pole = nič sa nezobrazí.</p>
			</td>
		</tr>
		<?php
	}
);

/**
 * Uloženie poľa (pridanie aj úprava kategórie).
 *
 * @param int $term_id ID kategórie.
 */
function heba_cat_bottom_text_save( $term_id ) {
	if ( ! isset( $_POST['heba_cat_bottom_text_nonce'] )
		|| ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['heba_cat_bottom_text_nonce'] ) ), 'heba_cat_bottom_text' ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	if ( ! isset( $_POST['heba_cat_bottom_text'] ) ) {
		return;
	}

	$text = trim( wp_kses_post( wp_unslash( $_POST['heba_cat_bottom_text'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	if ( '' === $text ) {
		delete_term_meta( $term_id, HEBA_CAT_BOTTOM_TEXT_META );
	} else {
		update_term_meta( $term_id, HEBA_CAT_BOTTOM_TEXT_META, $text );
	}
}
add_action( 'created_product_cat', 'heba_cat_bottom_text_save' );
add_action( 'edited_product_cat', 'heba_cat_bottom_text_save' );

/* -------------------------------------------------------------------------
 * Frontend: text pod produktmi
 * ---------------------------------------------------------------------- */

/**
 * Telefón v boxe „Neviete si vybrať?“. Ak vráti prázdny reťazec, box sa nevypíše.
 *
 * @return string
 */
function heba_cat_help_phone() {
	return (string) apply_filters( 'heba_cat_help_phone', '031 / 780 41 50' );
}

// Stránkovanie je woocommerce_after_shop_loop priorita 10, text ide hneď pod neho.
add_action(
	'woocommerce_after_shop_loop',
	function () {
		if ( ! is_product_category() || is_paged() ) {
			return;
		}

		$text = heba_cat_bottom_text( get_queried_object_id() );
		if ( '' === trim( $text ) ) {
			return;
		}

		// Text s vlastným kontaktným boxom (napr. Prenájom pomôcok) nemá druhý box „Neviete si vybrať?“.
		$phone = false !== strpos( $text, 'heba-contact-box' ) ? '' : heba_cat_help_phone();

		echo '<section class="heba-cat-text" aria-label="Viac o kategórii">';
		echo wp_kses_post( wpautop( $text ) );

		if ( '' !== $phone ) {
			printf(
				'<div class="heba-cat-text__help"><strong>Neviete si vybrať?</strong> <span>Zavolajte nám: <a href="tel:%1$s">%2$s</a></span></div>',
				esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ),
				esc_html( $phone )
			);
		}

		echo '</section>';
	},
	20
);

/* -------------------------------------------------------------------------
 * Frontend: úvod skrátený na mobile (tlačidlo „Viac“)
 * ---------------------------------------------------------------------- */

add_action(
	'wp_footer',
	function () {
		if ( ! is_product_category() ) {
			return;
		}
		?>
		<script>
		( function () {
			var el = document.querySelector( '.page-main-content .term-description' );
			if ( ! el || ! window.matchMedia( '(max-width: 767px)' ).matches ) {
				return;
			}
			el.classList.add( 'heba-clamp' );
			if ( el.scrollHeight <= el.clientHeight + 2 ) {
				el.classList.remove( 'heba-clamp' );
				return;
			}
			if ( ! el.id ) {
				el.id = 'heba-cat-intro';
			}
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'heba-cat-more';
			btn.setAttribute( 'aria-expanded', 'false' );
			btn.setAttribute( 'aria-controls', el.id );
			btn.textContent = 'Viac';
			btn.addEventListener( 'click', function () {
				var open = el.classList.toggle( 'heba-clamp' ) === false;
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				btn.textContent = open ? 'Menej' : 'Viac';
			} );
			el.insertAdjacentElement( 'afterend', btn );
			// Odsek s telefónom (odkaz tel:) ostane viditeľný pod „Viac“. Popis kategórie nemá triedy,
			// preto sa hľadá podľa odkazu.
			var keep = el.querySelectorAll( 'p' );
			for ( var i = keep.length - 1; i >= 0; i-- ) {
				if ( keep[ i ].querySelector( ':scope > a[href^="tel:"]' ) ) {
					keep[ i ].classList.add( 'heba-keep-visible' );
					btn.insertAdjacentElement( 'afterend', keep[ i ] );
				}
			}
		} )();
		</script>
		<?php
	},
	30
);
