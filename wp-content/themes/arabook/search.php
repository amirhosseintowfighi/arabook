<?php
/**
 * نتایج جست‌وجوی عمومی (جست‌وجوی محصولات را ووکامرس با قالب فروشگاه نمایش می‌دهد).
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main ab-container ab-container--narrow">
	<header class="ab-page-header">
		<h1 class="ab-page-title">
			<?php
			/* translators: %s: عبارت جست‌وجو */
			printf( esc_html__( 'نتایج جست‌وجو برای «%s»', 'arabook' ), esc_html( get_search_query() ) );
			?>
		</h1>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="ab-post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', 'search' );
			endwhile;
			?>
		</div>
		<?php arabook_pagination(); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/content', 'none' ); ?>
	<?php endif; ?>
</main>
<?php
get_footer();
