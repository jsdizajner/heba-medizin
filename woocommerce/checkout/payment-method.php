<?php
/**
 * Output a single payment method (heba-medizin).
 *
 * Card layout from Figma "Pokladňa – UX": radio, icon, title + short description, price on the right.
 * Card payment shows the same logo strip as the footer (Besteron, Visa, Mastercard, Apple Pay, Google Pay).
 * The gateway's own fields (if any) stay in .payment_box below the card.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 3.5.0
 */

defined( 'ABSPATH' ) || exit;

$heba_id   = $gateway->id;
$heba_icon = 'card';
$heba_fee  = 0.0;
$heba_desc = '';
$heba_title = '';

if ( 'cod' === $heba_id ) {
	// Text and fee follow the chosen delivery; the fee is charged only for the GLS courier (heba-core).
	$heba_delivery = function_exists( 'heba_co_chosen_delivery' ) ? heba_co_chosen_delivery() : 'courier';
	$heba_icon     = 'cod';
	$heba_fee      = ( 'courier' === $heba_delivery && defined( 'HEBA_COD_FEE_GROSS' ) ) ? (float) HEBA_COD_FEE_GROSS : 0.0;
	if ( 'pickup' === $heba_delivery ) {
		$heba_title = __( 'Platba pri vyzdvihnutí', 'medizin' );
		$heba_desc  = __( 'Zaplatíte v predajni v hotovosti alebo kartou.', 'medizin' );
	} elseif ( 'parcel' === $heba_delivery ) {
		$heba_desc = __( 'Zaplatíte pri prevzatí v ParcelShope alebo boxe.', 'medizin' );
	} else {
		$heba_desc = __( 'Zaplatíte kuriérovi pri prevzatí.', 'medizin' );
	}
} elseif ( 'bacs' === $heba_id ) {
	$heba_icon = 'bank';
	$heba_desc = __( 'Objednávku odošleme, keď príde platba (zvyčajne do 2 pracovných dní).', 'medizin' );
} elseif ( false !== strpos( $heba_id, 'besteron' ) ) {
	$heba_desc = __( 'Zaplatíte hneď kartou alebo mobilom.', 'medizin' );
}
if ( '' === $heba_desc ) {
	$heba_desc = wp_strip_all_tags( $gateway->get_description() );
}

$heba_strip = ( 'card' === $heba_icon && function_exists( 'heba_co_upload_url' ) ) ? heba_co_upload_url( '2023/12/Card-pay_light-background_horizontal-1.png' ) : '';
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $heba_id ); ?>">
	<div class="payment_title">
		<input id="payment_method_<?php echo esc_attr( $heba_id ); ?>" type="radio" class="input-radio"
			name="payment_method"
			value="<?php echo esc_attr( $heba_id ); ?>" <?php checked( $gateway->chosen, true ); ?>
			data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>"/>

		<label for="payment_method_<?php echo esc_attr( $heba_id ); ?>">
			<span class="heba-co-opt">
				<span class="heba-co-opt__icon"><?php echo function_exists( 'heba_co_icon' ) ? heba_co_icon( $heba_icon ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="heba-co-opt__text">
					<span class="heba-co-opt__title"><?php echo $heba_title ? esc_html( $heba_title ) : wp_kses_post( $gateway->get_title() ); ?></span>
					<span class="heba-co-opt__desc"><?php echo esc_html( $heba_desc ); ?></span>
					<?php if ( $heba_strip ) : ?>
						<img class="heba-co-opt__logos" src="<?php echo esc_url( $heba_strip ); ?>" alt="<?php esc_attr_e( 'Besteron, Visa, Mastercard, Maestro, Apple Pay, Google Pay', 'medizin' ); ?>" width="235" height="33" loading="lazy">
					<?php endif; ?>
				</span>
				<?php echo function_exists( 'heba_co_price_label' ) ? heba_co_price_label( $heba_fee, true ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</span>
		</label>
	</div>
	<?php if ( $gateway->has_fields() ) : ?>
		<div class="payment_box payment_method_<?php echo esc_attr( $heba_id ); ?>" <?php if ( ! $gateway->chosen ) : /* phpcs:ignore Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace */ ?>style="display:none;"<?php endif; /* phpcs:ignore Squiz.ControlStructures.ControlSignature.NewlineAfterOpenBrace */ ?>>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>
</li>
