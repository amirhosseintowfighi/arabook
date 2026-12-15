<?php
/**
 * سربرگ سایت.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?> class="no-js">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<script>document.documentElement.className = document.documentElement.className.replace( 'no-js', 'js' );</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#content"><?php esc_html_e( 'پرش به محتوای اصلی', 'arabook' ); ?></a>
<?php
if ( ! arabook_elementor_location( 'header' ) ) {
	get_template_part( 'template-parts/site-header' );
}
?>
<div id="content" class="site-content" tabindex="-1">
	<?php if ( ! is_front_page() ) : ?>
		<div class="ab-container ab-breadcrumb-wrap"><?php arabook_breadcrumb(); ?></div>
	<?php endif; ?>
