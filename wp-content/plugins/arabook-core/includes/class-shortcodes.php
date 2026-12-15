<?php
/**
 * شورت‌کدها و رندرکننده‌های مشترک بخش‌های صفحه اصلی.
 *
 * ابزارک‌های المنتور همین متدهای render_* را صدا می‌زنند؛ بنابراین بدون المنتور هم
 * همه بخش‌ها با شورت‌کد قابل استفاده‌اند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Shortcodes.
 */
class Shortcodes {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_shortcode( 'arabook_products', array( __CLASS__, 'shortcode_products' ) );
		add_shortcode( 'arabook_categories', array( __CLASS__, 'shortcode_categories' ) );
		add_shortcode( 'arabook_banner', array( __CLASS__, 'shortcode_banner' ) );
		add_filter( 'woocommerce_shortcode_products_query', array( __CLASS__, 'filter_products_query' ), 10, 3 );
	}

	/**
	 * عنوان و پیوند «مشاهده همه» یک بخش.
	 *
	 * @param string $title    عنوان.
	 * @param string $more_url پیوند.
	 * @param string $more     متن پیوند.
	 * @param string $tag      تگ عنوان.
	 * @param string $id       شناسه عنوان برای aria-labelledby.
	 * @return string
	 */
	public static function section_header( $title, $more_url = '', $more = '', $tag = 'h2', $id = '' ) {
		if ( '' === $title && '' === $more_url ) {
			return '';
		}
		$tag  = in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ? $tag : 'h2';
		$html = '<div class="arabook-section-head">';
		if ( '' !== $title ) {
			$html .= sprintf( '<%1$s class="arabook-section-title"%3$s>%2$s</%1$s>', $tag, esc_html( $title ), $id ? ' id="' . esc_attr( $id ) . '"' : '' );
		}
		if ( $more_url ) {
			$html .= '<a class="arabook-section-more" href="' . esc_url( $more_url ) . '">' . esc_html( $more ? $more : __( 'مشاهده همه', 'arabook-core' ) ) . Icons::get( 'arrow', 16 ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * رندر فهرست محصولات با شورت‌کد استاندارد ووکامرس (با کش و قالب‌های خود ووکامرس).
	 *
	 * @param array $args source,format,category,limit,columns,title,more_url,more_text,heading_tag.
	 * @return string
	 */
	public static function render_products( $args ) {
		$args = wp_parse_args(
			$args,
			array(
				'source'      => 'new',
				'format'      => '',
				'category'    => '',
				'limit'       => 8,
				'columns'     => 4,
				'title'       => '',
				'more_url'    => '',
				'more_text'   => '',
				'heading_tag' => 'h2',
			)
		);
		if ( ! class_exists( 'WC_Shortcode_Products' ) ) {
			return '';
		}

		$format = in_array( $args['format'], array( 'audio', 'printed' ), true ) ? $args['format'] : '';
		$atts   = array(
			'limit'    => (string) max( 1, min( 24, absint( $args['limit'] ) ) ),
			'columns'  => (string) max( 1, min( 6, absint( $args['columns'] ) ) ),
			'orderby'  => 'date',
			'order'    => 'DESC',
			'class'    => 'arabook-products' . ( $format ? ' arabook-fmt-' . $format : '' ),
			'category' => sanitize_title( $args['category'] ),
			'cat_operator' => 'IN',
		);
		$type   = 'products';
		switch ( $args['source'] ) {
			case 'sale':
				$type = 'sale_products';
				break;
			case 'featured':
				$atts['visibility'] = 'featured';
				break;
			case 'bestselling':
				$type = 'best_selling_products';
				break;
			case 'rating':
				$type = 'top_rated_products';
				break;
		}

		$shortcode = new Products_Shortcode( $atts, $type );
		$results   = $shortcode->results();
		$id        = 'arabook-products-' . wp_unique_id();
		$html      = '<section class="arabook-products-section" aria-labelledby="' . esc_attr( $id ) . '">';
		$html     .= self::section_header( $args['title'] ? $args['title'] : __( 'محصولات', 'arabook-core' ), $args['more_url'], $args['more_text'], $args['heading_tag'], $id );
		if ( empty( $results->ids ) ) {
			$html .= '<p class="arabook-empty-inline">' . esc_html__( 'فعلاً محصولی در این بخش وجود ندارد.', 'arabook-core' ) . '</p>';
		} else {
			$html .= $shortcode->get_content();
		}
		return $html . '</section>';
	}

	/**
	 * افزودن فیلتر نوع کتاب به پرس‌وجوی شورت‌کد ووکامرس.
	 *
	 * @param array  $query      آرگومان‌های WP_Query.
	 * @param array  $attributes ویژگی‌های شورت‌کد.
	 * @param string $type       نوع.
	 * @return array
	 */
	public static function filter_products_query( $query, $attributes, $type ) {
		if ( empty( $attributes['class'] ) || ! preg_match( '/arabook-fmt-(audio|printed)/', $attributes['class'], $m ) ) {
			return $query;
		}
		$query['tax_query']   = isset( $query['tax_query'] ) && is_array( $query['tax_query'] ) ? $query['tax_query'] : array(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$query['tax_query'][] = array(
			'taxonomy' => 'book_format',
			'field'    => 'slug',
			'terms'    => array( $m[1] ),
		);
		return $query;
	}

	/**
	 * رندر کارت‌های دسته‌بندی.
	 *
	 * @param array $args ids,limit,title,heading_tag,hide_empty,more_url,more_text.
	 * @return string
	 */
	public static function render_categories( $args ) {
		$args  = wp_parse_args(
			$args,
			array(
				'ids'         => array(),
				'limit'       => 6,
				'title'       => '',
				'heading_tag' => 'h2',
				'hide_empty'  => true,
				'more_url'    => '',
				'more_text'   => '',
			)
		);
		$query = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => (bool) $args['hide_empty'],
			'number'     => max( 1, min( 24, absint( $args['limit'] ) ) ),
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		);
		$ids = array_filter( array_map( 'absint', (array) $args['ids'] ) );
		if ( $ids ) {
			$query['include'] = $ids;
			$query['orderby'] = 'include';
			unset( $query['exclude'] );
		} else {
			$query['parent']   = 0;
			$query['orderby']  = 'meta_value_num';
			$query['meta_key'] = 'order'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- ترتیب استاندارد ووکامرس.
		}
		$terms = get_terms( $query );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return current_user_can( 'manage_product_terms' )
				? '<p class="arabook-admin-hint">' . esc_html__( 'هنوز دسته‌بندی محصولی (دارای محصول) ساخته نشده است. این پیام فقط برای مدیر دیده می‌شود.', 'arabook-core' ) . '</p>'
				: '';
		}

		$id   = 'arabook-cats-' . wp_unique_id();
		$html = '<section class="arabook-categories" aria-labelledby="' . esc_attr( $id ) . '">';
		$html .= self::section_header( $args['title'] ? $args['title'] : __( 'دسته‌بندی‌ها', 'arabook-core' ), $args['more_url'], $args['more_text'], $args['heading_tag'], $id );
		$html .= '<ul class="arabook-categories__grid">';
		foreach ( $terms as $term ) {
			$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$image    = $thumb_id
				? wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'decoding' => 'async' ) )
				: '<span class="arabook-categories__placeholder" aria-hidden="true">' . Icons::get( 'book', 40 ) . '</span>';
			$link     = get_term_link( $term );
			if ( is_wp_error( $link ) ) {
				continue;
			}
			$html .= sprintf(
				'<li class="arabook-categories__item"><a class="arabook-categories__link" href="%1$s"><span class="arabook-categories__media">%2$s</span><span class="arabook-categories__name">%3$s</span><span class="arabook-categories__count">%4$s</span></a></li>',
				esc_url( $link ),
				$image,
				esc_html( $term->name ),
				/* translators: %s: تعداد کتاب */
				esc_html( sprintf( _n( '%s کتاب', '%s کتاب', $term->count, 'arabook-core' ), arabook_display_number( number_format_i18n( $term->count ) ) ) )
			);
		}
		$html .= '</ul></section>';
		return $html;
	}

	/**
	 * رندر یک یا دو بنر.
	 *
	 * @param array $banners آرایه بنرها: image_id, image_alt, eyebrow, title, text, button, url, align.
	 * @param array $args    style (glass|solid), heading_tag, height (md|lg), first_is_lcp.
	 * @return string
	 */
	public static function render_banners( $banners, $args = array() ) {
		$args    = wp_parse_args(
			$args,
			array(
				'style'        => 'glass',
				'heading_tag'  => 'h2',
				'height'       => 'md',
				'first_is_lcp' => true,
			)
		);
		$banners = array_slice( array_values( array_filter( (array) $banners, 'is_array' ) ), 0, 2 );
		if ( ! $banners ) {
			return '';
		}
		$tag   = in_array( $args['heading_tag'], array( 'h1', 'h2', 'h3' ), true ) ? $args['heading_tag'] : 'h2';
		$style = in_array( $args['style'], array( 'glass', 'solid' ), true ) ? $args['style'] : 'glass';
		$html  = sprintf( '<div class="arabook-banners arabook-banners--count-%1$d arabook-banners--%2$s arabook-banners--h-%3$s">', count( $banners ), esc_attr( $style ), 'lg' === $args['height'] ? 'lg' : 'md' );

		foreach ( $banners as $i => $banner ) {
			$banner   = wp_parse_args(
				$banner,
				array(
					'image_id'  => 0,
					'image_alt' => '',
					'eyebrow'   => '',
					'title'     => '',
					'text'      => '',
					'button'    => '',
					'url'       => '',
					'align'     => 'start',
				)
			);
			$is_lcp   = 0 === $i && $args['first_is_lcp'];
			$image    = '';
			$image_id = absint( $banner['image_id'] );
			if ( $image_id ) {
				$image = wp_get_attachment_image(
					$image_id,
					'full',
					false,
					array(
						'class'         => 'arabook-banner__image',
						'alt'           => $banner['image_alt'],
						'loading'       => $is_lcp ? 'eager' : 'lazy',
						'fetchpriority' => $is_lcp ? 'high' : 'auto',
						'decoding'      => $is_lcp ? 'sync' : 'async',
						'sizes'         => count( $banners ) > 1 ? '(max-width: 768px) 100vw, 50vw' : '100vw',
					)
				);
			}
			$align = in_array( $banner['align'], array( 'start', 'center', 'end' ), true ) ? $banner['align'] : 'start';
			$html .= '<article class="arabook-banner arabook-banner--align-' . esc_attr( $align ) . ( $image ? '' : ' arabook-banner--no-image' ) . '">';
			$html .= $image ? $image : '<span class="arabook-banner__art" aria-hidden="true"></span>';
			$html .= '<div class="arabook-banner__content">';
			if ( $banner['eyebrow'] ) {
				$html .= '<p class="arabook-banner__eyebrow">' . esc_html( $banner['eyebrow'] ) . '</p>';
			}
			if ( $banner['title'] ) {
				$html .= sprintf( '<%1$s class="arabook-banner__title">%2$s</%1$s>', $tag, esc_html( $banner['title'] ) );
			}
			if ( $banner['text'] ) {
				$html .= '<p class="arabook-banner__text">' . esc_html( $banner['text'] ) . '</p>';
			}
			if ( $banner['button'] && $banner['url'] ) {
				$html .= '<a class="arabook-banner__button button" href="' . esc_url( $banner['url'] ) . '">' . esc_html( $banner['button'] ) . '</a>';
			}
			$html .= '</div></article>';
		}
		return $html . '</div>';
	}

	/**
	 * [arabook_products source="new" format="audio" category="" limit="8" columns="4" title="" more_url="" more_text=""]
	 *
	 * @param array $atts ویژگی‌ها.
	 * @return string
	 */
	public static function shortcode_products( $atts ) {
		$atts = shortcode_atts(
			array(
				'source'    => 'new',
				'format'    => '',
				'category'  => '',
				'limit'     => 8,
				'columns'   => 4,
				'title'     => '',
				'more_url'  => '',
				'more_text' => '',
			),
			$atts,
			'arabook_products'
		);
		return self::render_products( $atts );
	}

	/**
	 * [arabook_categories ids="12,15" limit="6" title=""]
	 *
	 * @param array $atts ویژگی‌ها.
	 * @return string
	 */
	public static function shortcode_categories( $atts ) {
		$atts        = shortcode_atts(
			array(
				'ids'       => '',
				'limit'     => 6,
				'title'     => '',
				'more_url'  => '',
				'more_text' => '',
			),
			$atts,
			'arabook_categories'
		);
		$atts['ids'] = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
		return self::render_categories( $atts );
	}

	/**
	 * [arabook_banner image="123" alt="" eyebrow="" title="" text="" button="" url="" style="glass"]
	 *
	 * @param array $atts ویژگی‌ها.
	 * @return string
	 */
	public static function shortcode_banner( $atts ) {
		$atts = shortcode_atts(
			array(
				'image'   => 0,
				'alt'     => '',
				'eyebrow' => '',
				'title'   => '',
				'text'    => '',
				'button'  => '',
				'url'     => '',
				'align'   => 'start',
				'style'   => 'glass',
			),
			$atts,
			'arabook_banner'
		);
		return self::render_banners(
			array(
				array(
					'image_id'  => absint( $atts['image'] ),
					'image_alt' => $atts['alt'],
					'eyebrow'   => $atts['eyebrow'],
					'title'     => $atts['title'],
					'text'      => $atts['text'],
					'button'    => $atts['button'],
					'url'       => $atts['url'],
					'align'     => $atts['align'],
				),
			),
			array( 'style' => $atts['style'] )
		);
	}
}
