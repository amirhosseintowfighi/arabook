<?php
/**
 * قالب پیش‌فرض (وبلاگ و بایگانی‌های عمومی).
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="site-main ab-container ab-container--narrow">
	<?php if ( is_home() && ! is_front_page() ) : ?>
		<header class="ab-page-header"><h1 class="ab-page-title"><?php single_post_title(); ?></h1></header>
	<?php endif; ?>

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
