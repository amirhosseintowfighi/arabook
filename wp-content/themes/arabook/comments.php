<?php
/**
 * دیدگاه‌ها (برای نوشته‌ها؛ نظرات محصول را ووکامرس مدیریت می‌کند).
 *
 * @package AraBook\Theme
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="ab-comments" aria-labelledby="ab-comments-title">
	<?php if ( have_comments() ) : ?>
		<h2 id="ab-comments-title" class="ab-comments__title">
			<?php
			$arabook_count = get_comments_number();
			/* translators: %s: تعداد دیدگاه */
			printf( esc_html( _n( '%s دیدگاه', '%s دیدگاه', $arabook_count, 'arabook' ) ), esc_html( number_format_i18n( $arabook_count ) ) );
			?>
		</h2>
		<ol class="ab-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
				)
			);
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php else : ?>
		<h2 id="ab-comments-title" class="screen-reader-text"><?php esc_html_e( 'دیدگاه‌ها', 'arabook' ); ?></h2>
	<?php endif; ?>

	<?php if ( ! comments_open() && get_comments_number() ) : ?>
		<p class="ab-comments__closed"><?php esc_html_e( 'امکان ثبت دیدگاه بسته شده است.', 'arabook' ); ?></p>
	<?php endif; ?>

	<?php comment_form( array( 'title_reply' => __( 'دیدگاه خود را بنویسید', 'arabook' ) ) ); ?>
</section>
