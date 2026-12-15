<?php
/**
 * کارت نوشته در فهرست‌ها.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'ab-post-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="ab-post-card__thumb" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( 'medium_large', array( 'alt' => '' ) ); ?></a>
	<?php endif; ?>
	<div class="ab-post-card__body">
		<?php the_title( '<h2 class="ab-post-card__title"><a href="' . esc_url( get_permalink() ) . '">', '</a></h2>' ); ?>
		<?php arabook_posted_on(); ?>
		<div class="ab-post-card__excerpt"><?php the_excerpt(); ?></div>
	</div>
</article>
