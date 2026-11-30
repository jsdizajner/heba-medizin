<?php

/**
 * Single Product Meta
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/single-product/meta.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see           https://docs.woocommerce.com/document/template-structure/
 * @author        WooThemes
 * @package       WooCommerce/Templates
 * @todo UPDATED ENUMS
 * @version       9.7.0
 */
//use Automattic\WooCommerce\Enums\ProductType;

defined('ABSPATH') || exit;

global $product;
?>
<div class="entry-product-meta">

	<?php do_action('woocommerce_product_meta_start'); ?>

	<?php // Stav skladu je v infobloku nad tlačidlom, pozri inc/stock-infoblock.php. ?>

	<div class="sku_wrapper meta-item">
		<br>
		<?php if (wc_product_sku_enabled() && ($product->get_sku() || $product->is_type('variable') === false)) { ?>
			<label class="meta-label"><?php esc_html_e('Sku:', 'medizin'); ?></label>
			<div class="meta-content">
				<span class="sku">
					<?php if ($sku = $product->get_sku()) : ?>
						<?php Medizin_Helper::e($sku); ?>
					<?php else : ?>
						-
					<?php endif; ?>
				</span>
			</div>
		<?php  } ?>
	</div>

	<?php if ( $ean = $product->get_global_unique_id() ) { ?>
	<!-- Ean -->
	<div class="ean_wrapper meta-item">
		<br>
			<label class="meta-label"><?php esc_html_e('EAN:', 'medizin'); ?></label>
			<div class="meta-content">
				<span class="ean">
					<?php echo esc_html($ean); ?>
				</span>
			</div>
		</div>
	<?php  } ?>

	<?php if ( $pcid = $product->get_meta("_importer_pcid", true) ) { ?>
	<!-- PCID -->
	<div class="pcid_wrapper meta-item">
		<br>
			<label class="meta-label"><?php esc_html_e('PCID:', 'medizin'); ?></label>
			<div class="meta-content">
				<span class="pcid">
					<?php echo esc_html($pcid); ?>
				</span>
			</div>
		</div>
	<?php  } ?>


	<!-- Product tags -->
	<?php if (Medizin::setting('single_product_tags_enable') === '1') : ?>
		<?php echo wc_get_product_tag_list($product->get_id(), ' / ', '<div class="tagged_as meta-item"><label class="meta-label">' . _n('Tag:', 'Tags:', count($product->get_tag_ids()), 'medizin') . '</label><div class="meta-content">', '</div></div>'); ?>
	<?php endif; ?>

	<?php do_action('woocommerce_product_meta_end'); ?>

</div>