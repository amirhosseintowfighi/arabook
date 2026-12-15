<?php
/**
 * ستون فیلترهای فروشگاه (در موبایل به کشوی کناری تبدیل می‌شود).
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_active_sidebar( 'shop-filters' ) ) {
	return;
}
?>
<aside id="ab-shop-filters" class="ab-shop__filters ab-drawer ab-drawer--start ab-drawer--desktop-static" aria-label="<?php esc_attr_e( 'فیلتر محصولات', 'arabook' ); ?>">
	<div class="ab-drawer__panel">
		<div class="ab-drawer__head">
			<span class="ab-drawer__title"><?php esc_html_e( 'فیلترها', 'arabook' ); ?></span>
			<button type="button" class="ab-icon-button" data-ab-drawer-close>
				<?php echo arabook_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<span class="screen-reader-text"><?php esc_html_e( 'بستن فیلترها', 'arabook' ); ?></span>
			</button>
		</div>
		<?php dynamic_sidebar( 'shop-filters' ); ?>
	</div>
	<div class="ab-drawer__backdrop" data-ab-drawer-close></div>
</aside>
