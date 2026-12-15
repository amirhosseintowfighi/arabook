<?php
/**
 * بایگانی نوشته‌ها.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main ab-container ab-container--narrow">
	<header class="ab-page-header">
		<?php the_archive_title( '<h1 class="ab-page-title">', '</h1>' ); ?>
		<?php the_archive_description( '<div class="ab-page-description">', '</div>' ); ?>
	</header>
	<?php if ( have_posts() ) : ?>
		<div class="ab-post-list">
			<?php
			while ( have_posts() ) :
				the_post();
				get_template_part( 'template-parts/content', get_post_type() );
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
