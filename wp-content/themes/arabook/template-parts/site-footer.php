<?php
/**
 * بخش پانوشت: معرفی، شبکه‌های اجتماعی، پیوندهای ضروری، تماس و نشان اینماد.
 *
 * محتوای تماس، شبکه‌ها و اینماد از تنظیمات افزونه آرابوک خوانده می‌شود.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

$arabook_core   = class_exists( '\AraBook\Core\Store_Info' );
$arabook_about  = $arabook_core ? arabook_get_option( 'footer_about' ) : '';
$arabook_social = $arabook_core ? \AraBook\Core\Store_Info::render_social( array( 'show_labels' => false ) ) : '';
$arabook_info   = $arabook_core ? \AraBook\Core\Store_Info::render_contact( array( 'fields' => array( 'phone', 'mobile', 'email', 'address' ) ) ) : '';
$arabook_enamad = $arabook_core ? \AraBook\Core\Store_Info::render_enamad() : '';
?>
<footer class="ab-footer">
	<?php if ( get_theme_mod( 'arabook_footer_illustration', true ) ) : ?>
		<svg class="ab-footer__horizon" viewBox="0 0 1440 180" preserveAspectRatio="none" aria-hidden="true" focusable="false">
			<path d="M0 110C160 70 300 80 450 104S760 140 930 100 1240 50 1440 86V180H0Z" fill="#85845f" opacity=".45"/>
			<path d="M0 132C200 100 380 110 560 132S900 160 1100 126 1330 100 1440 112V180H0Z" fill="#526653" opacity=".8"/>
			<path d="M0 156C240 136 480 146 720 160S1200 170 1440 150V180H0Z" fill="#1f3a40"/>
		</svg>
		<svg class="ab-footer__stars" viewBox="0 0 1200 120" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
				<g fill="none" stroke="#d6b88c" stroke-width="1" opacity=".55"><path d="M140 30 210 70 260 40 330 84"/><path d="M880 24 930 60 1010 46 1060 88"/></g>
			<g fill="#e9e0d0"><circle cx="140" cy="30" r="2.4"/><circle cx="210" cy="70" r="2"/><circle cx="260" cy="40" r="2.4"/><circle cx="330" cy="84" r="2"/><circle cx="880" cy="24" r="2.4"/><circle cx="930" cy="60" r="2"/><circle cx="1010" cy="46" r="2.4"/><circle cx="1060" cy="88" r="2"/><circle cx="520" cy="30" r="1.2" opacity=".6"/><circle cx="640" cy="80" r="1.2" opacity=".6"/><circle cx="740" cy="40" r="1.2" opacity=".6"/><circle cx="420" cy="96" r="1" opacity=".5"/></g>
		</svg>
	<?php endif; ?>
	<div class="ab-container ab-footer__grid">
		<section class="ab-footer__col ab-footer__brand" aria-label="<?php esc_attr_e( 'درباره فروشگاه', 'arabook' ); ?>">
			<a class="ab-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<img src="<?php echo esc_url( ARABOOK_THEME_URI . '/assets/images/arabook-logo.webp' ); ?>" width="72" height="72" alt="" loading="lazy" decoding="async">
				<span><?php bloginfo( 'name' ); ?></span>
			</a>
			<?php if ( $arabook_about ) : ?>
				<p class="ab-footer__about"><?php echo esc_html( $arabook_about ); ?></p>
			<?php endif; ?>
			<?php echo $arabook_social; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape در افزونه. ?>
		</section>

		<nav class="ab-footer__col" aria-labelledby="ab-footer-links-title">
			<h2 id="ab-footer-links-title" class="ab-footer__title"><?php esc_html_e( 'پیوندهای ضروری', 'arabook' ); ?></h2>
			<?php
			if ( has_nav_menu( 'footer' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'footer',
						'container'      => false,
						'menu_class'     => 'ab-footer__menu',
						'depth'          => 1,
						'fallback_cb'    => false,
					)
				);
			} elseif ( class_exists( 'WooCommerce' ) ) {
				echo '<ul class="ab-footer__menu">';
				echo '<li><a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'فروشگاه', 'arabook' ) . '</a></li>';
				echo '<li><a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">' . esc_html__( 'حساب کاربری', 'arabook' ) . '</a></li>';
				$arabook_privacy = get_privacy_policy_url();
				if ( $arabook_privacy ) {
					echo '<li><a href="' . esc_url( $arabook_privacy ) . '">' . esc_html__( 'حریم خصوصی', 'arabook' ) . '</a></li>';
				}
				echo '</ul>';
			}
			?>
		</nav>

		<?php if ( $arabook_info ) : ?>
			<section class="ab-footer__col" aria-labelledby="ab-footer-contact-title">
				<h2 id="ab-footer-contact-title" class="ab-footer__title"><?php esc_html_e( 'تماس با ما', 'arabook' ); ?></h2>
				<?php echo $arabook_info; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape در افزونه. ?>
			</section>
		<?php endif; ?>

		<?php if ( $arabook_enamad || is_active_sidebar( 'footer-extra' ) ) : ?>
			<section class="ab-footer__col ab-footer__trust" aria-labelledby="ab-footer-trust-title">
				<h2 id="ab-footer-trust-title" class="ab-footer__title"><?php esc_html_e( 'اعتماد و مجوزها', 'arabook' ); ?></h2>
				<?php echo $arabook_enamad; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- پاک‌سازی‌شده در افزونه. ?>
				<?php dynamic_sidebar( 'footer-extra' ); ?>
			</section>
		<?php endif; ?>
	</div>
	<div class="ab-footer__bottom">
		<div class="ab-container">
			<p class="ab-footer__copyright"><?php echo esc_html( arabook_copyright_text() ); ?></p>
			<?php $arabook_credit = arabook_footer_credit(); ?>
			<?php if ( '' !== $arabook_credit ) : ?>
				<p class="ab-footer__credit"><?php echo wp_kses( $arabook_credit, array( 'a' => array( 'href' => true, 'lang' => true, 'rel' => true ), 'span' => array( 'class' => true, 'role' => true, 'aria-label' => true ) ) ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</footer>
