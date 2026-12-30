<?php
/**
 * Slovak fallbacks for strings that show up in English on the site
 * (result count on shop / category / search pages, FiboSearch "in" in suggestions).
 *
 * Applied only while the string is still untranslated, so an updated language pack wins.
 * The result count is matched by its English text in any text domain: on this site it stays
 * English although it is printed by the standard WooCommerce template, so the domain is not
 * a reliable key.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Slovak text for an untranslated English source string, or null.
 */
function heba_sk_fallback_for( $text, $domain ) {
	static $map = null;
	if ( null === $map ) {
		$map = array(
			'Showing the single result'                   => 'Zobrazený 1 produkt',
			'Showing all %d result'                       => 'Počet produktov: %d',
			'Showing all %d results'                      => 'Počet produktov: %d',
			'Showing %1$d&ndash;%2$d of %3$d result'      => 'Zobrazené %1$d&ndash;%2$d z %3$d produktov',
			'Showing %1$d&ndash;%2$d of %3$d results'     => 'Zobrazené %1$d&ndash;%2$d z %3$d produktov',
			"Showing %1\$d\u{2013}%2\$d of %3\$d results" => "Zobrazené %1\$d\u{2013}%2\$d z %3\$d produktov",
			// Aktívne filtre nad zoznamom produktov (rodičovská téma Medizin, blok .medizin-active-filters).
			'Active filters'                              => 'Aktívne filtre',
			'Active filters:'                             => 'Aktívne filtre:',
			'Clear all'                                   => 'Zrušiť všetky',
			'Remove filter'                               => 'Zrušiť filter',
			'Remove filter %s'                            => 'Zrušiť filter %s',
			'Remove filter: %s'                           => 'Zrušiť filter: %s',
			'Remove filter %1$s %2$s'                     => 'Zrušiť filter %1$s %2$s',
			'Remove filter %1$s: %2$s'                    => 'Zrušiť filter %1$s: %2$s',
			// Popisy pre čítačky obrazovky (FiboSearch, pole množstva WooCommerce).
			'Products search'                             => 'Vyhľadávanie produktov',
			'Product quantity'                            => 'Množstvo',
			'%s quantity'                                 => '%s – množstvo',
			// Môj účet (hosť): registrácia WooCommerce, prihlásenie prístupovým kľúčom Wordfence.
			'A link to set a new password will be sent to your email address.' => 'Na váš e-mail vám pošleme odkaz na nastavenie hesla.',
			'Log In with a Passkey'                       => 'Prihlásiť sa prístupovým kľúčom',
		);
	}
	if ( isset( $map[ $text ] ) ) {
		return $map[ $text ];
	}
	// Odkaz na zrušenie výberu variantu (WooCommerce variable.php, Insight Swatches templates/swatches-single.php).
	if ( 'Clear' === $text && in_array( $domain, array( 'woocommerce', 'medizin', 'insight-swatches' ), true ) ) {
		return 'Zrušiť výber';
	}
	if ( 'ajax-search-for-woocommerce' === $domain && 'in' === $text ) {
		return 'v';
	}
	// Oddeľovač medzi prihlásením heslom a prístupovým kľúčom (Wordfence Login Security).
	if ( 'or' === $text && 0 === strpos( (string) $domain, 'wordfence' ) ) {
		return 'alebo';
	}
	if ( 'ajax-search-for-woocommerce' === $domain && 'Search' === $text ) {
		return 'Hľadať';
	}
	return null;
}

add_filter( 'gettext', function ( $translation, $text, $domain ) {
	if ( $translation !== $text ) {
		return $translation;
	}
	$sk = heba_sk_fallback_for( $text, $domain );
	return null === $sk ? $translation : $sk;
}, 20, 3 );

add_filter( 'gettext_with_context', function ( $translation, $text, $context, $domain ) {
	if ( $translation !== $text ) {
		return $translation;
	}
	$sk = heba_sk_fallback_for( $text, $domain );
	return null === $sk ? $translation : $sk;
}, 20, 4 );

function heba_sk_fallback_plural( $translation, $single, $plural, $domain ) {
	if ( $translation !== $single && $translation !== $plural ) {
		return $translation;
	}
	$sk = heba_sk_fallback_for( $translation, $domain );
	return null === $sk ? $translation : $sk;
}

add_filter( 'ngettext', function ( $translation, $single, $plural, $number, $domain ) {
	return heba_sk_fallback_plural( $translation, $single, $plural, $domain );
}, 20, 5 );

add_filter( 'ngettext_with_context', function ( $translation, $single, $plural, $number, $context, $domain ) {
	return heba_sk_fallback_plural( $translation, $single, $plural, $domain );
}, 20, 6 );

/**
 * Labels of the sort dropdown on shop / category / search pages.
 *
 * The parent theme Medizin renames the options to its own strings ('Default', 'Latest', ...)
 * and its Slovak translation of 'Default' is "Žiadne", so the default sort read
 * "Zoradiť podľa: Žiadne". Runs after Medizin (priority 10) and sets the labels directly.
 */
add_filter( 'woocommerce_catalog_orderby', function ( $options ) {
	$labels = array(
		'menu_order' => 'Odporúčané',
		'popularity' => 'Najpredávanejšie',
		'rating'     => 'Najlepšie hodnotené',
		'date'       => 'Najnovšie',
		'price'      => 'Od najlacnejšieho',
		'price-desc' => 'Od najdrahšieho',
	);
	foreach ( $labels as $key => $label ) {
		if ( isset( $options[ $key ] ) ) {
			$options[ $key ] = $label;
		}
	}
	return $options;
}, 20 );

/**
 * Accessible name of the sort dropdown: Medizin's 'Shop order' is translated as
 * "Objednávka" (an order the customer places), which screen readers then announce.
 */
add_filter( 'gettext', function ( $translation, $text, $domain ) {
	if ( 'medizin' === $domain && 'Shop order' === $text ) {
		return 'Zoradenie produktov';
	}
	return $translation;
}, 20, 3 );

/**
 * Variant reset link: fallback when the text does not go through gettext (e.g. a parent template
 * hardcodes "Clear").
 */
add_filter( 'woocommerce_reset_variations_link', function ( $html ) {
	return str_replace( '>Clear<', '>Zrušiť výber<', $html );
}, 20 );

/**
 * Active filters block of the parent theme Medizin: fallback when its strings do not go
 * through gettext (hardcoded in the template). Runs on the rendered HTML of product lists only.
 */
add_action( 'template_redirect', function () {
	if ( is_admin() || wp_doing_ajax() || ! ( is_shop() || is_product_taxonomy() || is_search() ) ) {
		return;
	}
	ob_start( function ( $html ) {
		if ( false === strpos( $html, 'medizin-active-filters' ) ) {
			return $html;
		}
		return strtr( $html, array(
			'aria-label="Active filters"'                => 'aria-label="Aktívne filtre"',
			'>Active filters:<'                          => '>Aktívne filtre:<',
			'class="active-filters-clear">Clear all<'    => 'class="active-filters-clear">Zrušiť všetky<',
			'aria-label="Remove filter '                 => 'aria-label="Zrušiť filter ',
			'title="Remove filter '                      => 'title="Zrušiť filter ',
		) );
	} );
}, 1 );
