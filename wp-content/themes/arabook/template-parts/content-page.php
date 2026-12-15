<?php
/**
 * محتوای برگه.
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'ab-entry' ); ?>>
	<header class="ab-page-header">
		<?php the_title( '<h1 class="ab-page-title">', '</h1>' ); ?>
	</header>
	<div class="ab-entry__content">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<nav class="ab-page-links" aria-label="' . esc_attr__( 'صفحه‌های برگه', 'arabook' ) . '">',
				'after'  => '</nav>',
			)
		);
		?>
	</div>
</article>
