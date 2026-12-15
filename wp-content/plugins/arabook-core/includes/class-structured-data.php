<?php
/**
 * غنی‌سازی داده ساختاریافته محصول ووکامرس با ویژگی‌های کتاب.
 *
 * ووکامرس خودش Product و BreadcrumbList را تولید می‌کند. این کلاس schema تازه‌ای چاپ نمی‌کند؛
 * فقط همان خروجی ووکامرس را با نوع Book/Audiobook و ویژگی‌های author، isbn، readBy و … تکمیل می‌کند.
 * اگر افزونه سئویی (مثل Rank Math) schema ووکامرس را حذف کند، این فیلتر هم اجرا نمی‌شود و تکراری پدید نمی‌آید.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Structured_Data.
 */
class Structured_Data {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_structured_data_product', array( $this, 'enrich' ), 10, 2 );
		add_action( 'init', array( $this, 'avoid_duplicate_breadcrumbs' ), 20 );
	}

	/**
	 * افزودن ویژگی‌های کتاب.
	 *
	 * @param array       $markup  داده.
	 * @param \WC_Product $product محصول.
	 * @return array
	 */
	public function enrich( $markup, $product ) {
		if ( ! is_array( $markup ) || ! $product instanceof \WC_Product ) {
			return $markup;
		}
		$type = arabook_get_book_type( $product );
		if ( ! $type ) {
			return $markup;
		}

		$markup['@type'] = array( 'Product', 'audio' === $type ? 'Audiobook' : 'Book' );

		$authors = $this->people( $product->get_id(), 'book_author' );
		if ( $authors ) {
			$markup['author'] = $authors;
		}
		$publisher = $product->get_meta( '_arabook_publisher' );
		if ( $publisher ) {
			$markup['publisher'] = array(
				'@type' => 'Organization',
				'name'  => $publisher,
			);
		}
		$translator = $product->get_meta( '_arabook_translator' );
		if ( $translator ) {
			$markup['translator'] = array(
				'@type' => 'Person',
				'name'  => $translator,
			);
		}
		$markup['inLanguage'] = 'fa';

		if ( 'audio' === $type ) {
			$markup['bookFormat'] = 'https://schema.org/AudiobookFormat';
			$narrators            = $this->people( $product->get_id(), 'book_narrator' );
			if ( $narrators ) {
				$markup['readBy'] = $narrators;
			}
			$duration = arabook_duration_iso8601( (int) $product->get_meta( '_arabook_duration' ) );
			if ( $duration ) {
				$markup['duration'] = $duration;
			}
		} else {
			$cover                = $product->get_meta( '_arabook_cover_type' );
			$markup['bookFormat'] = 'hardcover' === $cover ? 'https://schema.org/Hardcover' : ( 'paperback' === $cover ? 'https://schema.org/Paperback' : 'https://schema.org/Book' );
			if ( 'https://schema.org/Book' === $markup['bookFormat'] ) {
				unset( $markup['bookFormat'] );
			}
			$isbn = $product->get_meta( '_arabook_isbn' );
			if ( $isbn ) {
				$markup['isbn'] = str_replace( '-', '', $isbn );
			}
			$pages = (int) $product->get_meta( '_arabook_pages' );
			if ( $pages ) {
				$markup['numberOfPages'] = $pages;
			}
		}

		return $markup;
	}

	/**
	 * فهرست اشخاص برای schema.
	 *
	 * @param int    $product_id شناسه.
	 * @param string $taxonomy   طبقه‌بندی.
	 * @return array
	 */
	private function people( $product_id, $taxonomy ) {
		$terms = get_the_terms( $product_id, $taxonomy );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return array();
		}
		$out = array();
		foreach ( $terms as $term ) {
			$item = array(
				'@type' => 'Person',
				'name'  => $term->name,
			);
			$url = get_term_link( $term );
			if ( ! is_wp_error( $url ) ) {
				$item['url'] = $url;
			}
			$out[] = $item;
		}
		return $out;
	}

	/**
	 * وقتی Yoast یا Rank Math فعال است، BreadcrumbList آن‌ها در گراف schema خودشان هست؛
	 * پس داده ساختاریافته خرده‌نان ووکامرس حذف می‌شود تا تکراری نشود (خود خرده‌نان دیداری باقی می‌ماند).
	 */
	public function avoid_duplicate_breadcrumbs() {
		if ( ! arabook_seo_plugin_active() || ! function_exists( 'WC' ) || ! WC()->structured_data ) {
			return;
		}
		remove_action( 'woocommerce_breadcrumb', array( WC()->structured_data, 'generate_breadcrumblist_data' ), 10 );
	}
}
