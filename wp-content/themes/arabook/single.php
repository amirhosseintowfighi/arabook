<?php
/**
 * تک‌نوشته.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( arabook_elementor_location( 'single' ) ) {
	get_footer();
	return;
}
?>
<main id="primary" class="site-main ab-container ab-container--narrow">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'ab-entry' ); ?>>
			<header class="ab-page-header">
				<?php the_title( '<h1 class="ab-page-title">', '</h1>' ); ?>
				<?php arabook_posted_on(); ?>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="ab-entry__thumb"><?php the_post_thumbnail( 'large', array( 'fetchpriority' => 'high' ) ); ?></figure>
			<?php endif; ?>
			<div class="ab-entry__content">
				<?php
				the_content();
				wp_link_pages(
					array(
						'before' => '<nav class="ab-page-links" aria-label="' . esc_attr__( 'صفحه‌های نوشته', 'arabook' ) . '">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
		</article>
		<?php
		the_post_navigation(
			array(
				'prev_text'          => '<span class="ab-nav-label">' . esc_html__( 'نوشته قبلی', 'arabook' ) . '</span> %title',
				'next_text'          => '<span class="ab-nav-label">' . esc_html__( 'نوشته بعدی', 'arabook' ) . '</span> %title',
				'screen_reader_text' => __( 'پیمایش نوشته‌ها', 'arabook' ),
			)
		);
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
	endwhile;
	?>
</main>
<?php
get_footer();
