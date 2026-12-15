<?php
/**
 * پانوشت سایت.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
</div><!-- #content -->
<?php
if ( ! arabook_elementor_location( 'footer' ) ) {
	get_template_part( 'template-parts/site-footer' );
}
wp_footer();
?>
</body>
</html>
