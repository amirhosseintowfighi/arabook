<?php
/**
 * بخش سربرگ: لوگو، جست‌وجو، حساب کاربری، سبد خرید و منوی اصلی.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

$arabook_has_wc     = class_exists( 'WooCommerce' );
$arabook_has_search = get_theme_mod( 'arabook_header_search', true );
$arabook_account    = $arabook_has_wc ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
?>
<header id="masthead" class="ab-header">
	<div class="ab-container ab-header__bar">
		<button type="button" class="ab-icon-button ab-menu-toggle" aria-controls="ab-mobile-nav" aria-expanded="false" data-ab-drawer-open="ab-mobile-nav">
			<?php echo arabook_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="screen-reader-text"><?php esc_html_e( 'باز کردن منو', 'arabook' ); ?></span>
		</button>

		<?php arabook_site_branding(); ?>

		<?php if ( $arabook_has_search ) : ?>
			<div class="ab-header__search"><?php arabook_search_form( 'ab-header-search' ); ?></div>
		<?php endif; ?>

		<div class="ab-header__actions">
			<a class="ab-icon-button ab-header-account" href="<?php echo esc_url( $arabook_account ); ?>">
				<?php echo arabook_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="ab-header-account__label"><?php echo is_user_logged_in() ? esc_html__( 'حساب من', 'arabook' ) : esc_html__( 'ورود / ثبت‌نام', 'arabook' ); ?></span>
			</a>
			<?php
			if ( $arabook_has_wc ) {
				arabook_header_cart();
			}
			?>
		</div>
	</div>

	<?php if ( has_nav_menu( 'primary' ) ) : ?>
		<nav class="ab-nav" aria-label="<?php esc_attr_e( 'منوی اصلی', 'arabook' ); ?>">
			<div class="ab-container">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'ab-menu',
						'depth'          => 2,
						'fallback_cb'    => false,
					)
				);
				?>
			</div>
		</nav>
	<?php endif; ?>

	<?php if ( $arabook_has_search ) : ?>
		<div class="ab-container ab-header__search-mobile"><?php arabook_search_form( 'ab-header-search-m' ); ?></div>
	<?php endif; ?>
</header>

<div id="ab-mobile-nav" class="ab-drawer ab-drawer--start" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'منو', 'arabook' ); ?>" hidden>
	<div class="ab-drawer__panel">
		<div class="ab-drawer__head">
			<span class="ab-drawer__title"><?php esc_html_e( 'منو', 'arabook' ); ?></span>
			<button type="button" class="ab-icon-button" data-ab-drawer-close>
				<?php echo arabook_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن منو', 'arabook' ); ?></span>
			</button>
		</div>
		<?php
		if ( has_nav_menu( 'primary' ) ) {
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'            => 'nav',
					'container_aria_label' => __( 'منوی اصلی', 'arabook' ),
					'menu_class'     => 'ab-mobile-menu',
					'menu_id'        => 'ab-mobile-menu',
					'depth'          => 2,
					'fallback_cb'    => false,
					'items_wrap'     => '<ul id="%1$s" class="%2$s">%3$s</ul>',
				)
			);
		}
		?>
		<ul class="ab-mobile-menu ab-mobile-menu--secondary">
			<li><a href="<?php echo esc_url( $arabook_account ); ?>"><?php echo is_user_logged_in() ? esc_html__( 'حساب کاربری', 'arabook' ) : esc_html__( 'ورود / ثبت‌نام', 'arabook' ); ?></a></li>
			<?php if ( $arabook_has_wc ) : ?>
				<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'سبد خرید', 'arabook' ); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
	<div class="ab-drawer__backdrop" data-ab-drawer-close></div>
</div>
