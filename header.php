<?php

/**
 * The header.
 *
 * This is the template that displays all of the <head> section
 *
 * @link     https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package  Heba
 * @since    1.0
 */
?>
	<!DOCTYPE html>
<html <?php language_attributes(); ?> <?php html_class(); ?>>

	<head>
		<!-- Domain Verification -->
		<meta name="facebook-domain-verification" content="c0xpgno74m6goeodmx7gg06gma9xjw" />
		<meta name="facebook-domain-verification" content="4i9urk7hs1b126kabsrqtls1zmuch5" />

		<?php Medizin_THA::instance()->head_top(); ?>
		<meta charset="<?php echo esc_attr(get_bloginfo('charset', 'display')); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<link rel="profile" href="https://gmpg.org/xfn/11">
		<?php if (is_singular() && pings_open(get_queried_object())) : ?>
			<link rel="pingback" href="<?php echo esc_url(get_bloginfo('pingback_url', 'display')); ?>">
		<?php endif; ?>
		<?php Medizin_THA::instance()->head_bottom(); ?>
		<?php wp_head(); ?>

        <!-- Google tag - ADS (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=AW-625375761"></script> <script> window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', 'AW625375761'); </script>

        <!-- Google tag - GA4 (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id=G-PJN3JVQLV0"></script> <script>   window.dataLayer = window.dataLayer || [];   function gtag(){dataLayer.push(arguments);}   gtag('js', new Date());   gtag('config', 'G-PJN3JVQLV0'); </script>

		<?php do_action('heba_head_tag'); ?>
	</head>

<body <?php body_class(); ?> <?php Medizin::body_attributes(); ?>>

<?php wp_body_open(); ?>
<nav class="mobile-navigation-bottom" aria-label="<?php echo esc_attr__( 'Mobilná navigácia', 'medizin' ); ?>">
    <ul class="mobile-navigation-bottom-nav-items">
        <li class="mobile-navigation-bottom-nav-item" id="MobileMenuToggler">
            <a href="#MobileMenuOverlay" class="mbm-link" role="button" aria-controls="MobileMenuOverlay" aria-expanded="false">
                <i class="mbm-icon">
                    <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path id="CategoriesIcon" class="CategoriesIcon " d="M3.5 4.66675H24.5V7.00008H3.5V4.66675ZM3.5 12.8334H17.5V15.1667H3.5V12.8334ZM3.5 21.0001H24.5V23.3334H3.5V21.0001Z" fill="#3886C7"/>
                    </svg>
                </i>
                <span><?php echo esc_html__( 'Kategórie', 'medizin' ); ?></span>
            </a>
        </li>
        <li class="mobile-navigation-bottom-nav-item" id="FocusSearchInput">
            <a href="#mobileSearchFocus" class="mbm-link">
                <i class="mbm-icon"><img src="<?php echo esc_url( get_stylesheet_directory_uri()); ?>/assets/images/mobil-hladat.svg" alt="" /></i>
                <span><?php echo esc_html__( 'Hľadanie', 'medizin' ); ?></span>
            </a>
        </li>
        <li class="mobile-navigation-bottom-nav-item">
            <a href="<?php echo wc_get_cart_url(); ?>" class="mbm-link">
                <i class="mbm-icon"><img src="<?php echo esc_url( get_stylesheet_directory_uri()); ?>/assets/images/mobil-kosik.svg" alt="" /><?php echo heba_mobile_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from an int. ?></i>
                <span><?php echo esc_html__( 'Košík', 'medizin' ); ?></span>
            </a>
        </li>
        <li class="mobile-navigation-bottom-nav-item">
            <a href="<?php echo get_permalink( get_option('woocommerce_myaccount_page_id') ); ?>" class="mbm-link">
                <i class="mbm-icon"><img src="<?php echo esc_url( get_stylesheet_directory_uri()); ?>/assets/images/mobil-ucet.svg" alt="" /></i>
                <span><?php echo esc_html__( 'Účet', 'medizin' ); ?></span>
            </a>
        </li>
    </ul>
</nav>
<div class="mobile-menu-overlay" id="MobileMenuOverlay" role="dialog" aria-modal="true" aria-label="<?php echo esc_attr__( 'Kategórie', 'medizin' ); ?>">
    <div class="mbo-top">
        <img src="<?php echo get_stylesheet_directory_uri(); ?>/assets/images/mbo-logo.svg" class="mobile-menu-overlay-logo" alt="Heba"/>
        <button type="button" class="mbo-icon mbo-close" id="MBOCloseIcon" aria-label="<?php echo esc_attr__( 'Zavrieť kategórie', 'medizin' ); ?>"><img src="<?php echo get_stylesheet_directory_uri(); ?>/assets/images/mobil-krizik-cierny.svg" alt="" /></button>
    </div>
    <div class="mbo-menu">
        <ul class="mbo-categories">
            <?php
            // Same top-level items and order as the desktop primary menu.
            // Fallback: top-level product categories without "Nezaradené" and empty ones.
            $heba_mbo_items = array();
            $heba_locations = get_nav_menu_locations();
            if ( ! empty( $heba_locations['primary'] ) ) {
                foreach ( (array) wp_get_nav_menu_items( $heba_locations['primary'] ) as $heba_item ) {
                    if ( 0 === (int) $heba_item->menu_item_parent ) {
                        $heba_mbo_items[] = array( 'url' => $heba_item->url, 'title' => $heba_item->title );
                    }
                }
            }
            if ( empty( $heba_mbo_items ) ) {
                $categories = get_terms( array(
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => true,
                    'parent'     => 0,
                    'orderby'    => 'menu_order',
                    'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
                ) );
                if ( ! is_wp_error( $categories ) ) {
                    foreach ( $categories as $category ) {
                        $heba_mbo_items[] = array( 'url' => get_term_link( $category ), 'title' => $category->name );
                    }
                }
            }
            foreach ( $heba_mbo_items as $heba_item ) {
                echo '<li class="mbo-category">
            <a href="' . esc_url( $heba_item['url'] ) . '" class="mbo-link">' . esc_html( $heba_item['title'] ) . '</a>
            <i class="mbo-icon"><img src="' . esc_url( get_stylesheet_directory_uri() ) . '/assets/images/mbo-chevron.svg" alt="" /></i>
        </li>';
            }
            ?>
        </ul>
    </div>
</div>
<script>
    document.getElementById("FocusSearchInput").addEventListener("click", () => {
        document.getElementById("dgwt-wcas-search-input-1").focus();
    });
    var burgerMenu = document.getElementById('MobileMenuToggler');
    var overlay = document.getElementById('MobileMenuOverlay');
    var MBOCloseIcons = document.getElementById('MBOCloseIcon');
    var MBMToggle = document.getElementById('CategoriesIcon');
    var burgerLink = burgerMenu.querySelector('a');
    function hebaSetMenu(open) {
        burgerLink.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            // The overlay fades in (visibility transition), so focus once it is visible.
            setTimeout(function () {
                var first = overlay.querySelector('.mbo-link');
                if (first && overlay.classList.contains("overlay")) { first.focus(); }
            }, 350);
        } else {
            burgerLink.focus();
        }
    }
    MBOCloseIcons.addEventListener('click', function () {
        overlay.classList.toggle("overlay");
        burgerMenu.classList.remove("close");
        MBMToggle.classList.remove("CategoriesClose");
        hebaSetMenu(overlay.classList.contains("overlay"));
    });
    burgerMenu.addEventListener('click',function(e){
        e.preventDefault();
        this.classList.toggle("close");
        MBMToggle.classList.toggle("CategoriesClose");
        overlay.classList.toggle("overlay");
        hebaSetMenu(overlay.classList.contains("overlay"));
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && overlay.classList.contains("overlay")) {
            MBOCloseIcons.click();
        }
    });
</script>

<?php Medizin_Templates::pre_loader(); ?>

<div id="page" class="site">
	<div class="content-wrapper">
<?php Medizin_Templates::slider('above'); ?>
<?php Medizin_Top_Bar::instance()->render(); ?>

<?php get_template_part('template-parts/header/entry'); ?>

<?php Medizin_Templates::slider('below'); ?>
<?php Medizin_Title_Bar::instance()->render(); ?>
