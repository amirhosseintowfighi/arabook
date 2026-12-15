<?php
/**
 * گسترش جست‌وجوی محصولات به نویسنده، گوینده، مترجم، ناشر و شابک.
 *
 * جست‌وجوی پیش‌فرض وردپرس فقط عنوان، خلاصه و متن را می‌گردد. این کلاس با یک زیرپرس‌وجوی امن
 * ($wpdb->prepare و esc_like) محصولاتی را هم برمی‌گرداند که نام نویسنده/گوینده یا ناشر، مترجم و شابکشان
 * با عبارت جست‌وجو تطبیق دارد.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Search.
 */
class Search {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'posts_search', array( $this, 'extend' ), 10, 2 );
	}

	/**
	 * افزودن شرط OR به بند جست‌وجو.
	 *
	 * @param string    $search بند جست‌وجو.
	 * @param \WP_Query $query  پرس‌وجو.
	 * @return string
	 */
	public function extend( $search, $query ) {
		global $wpdb;
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || '' === trim( $search ) ) {
			return $search;
		}
		$post_type = (array) $query->get( 'post_type' );
		if ( array( 'product' ) !== array_values( $post_type ) ) {
			return $search;
		}
		$term = trim( (string) $query->get( 's' ) );
		if ( '' === $term || mb_strlen( $term ) > 100 ) {
			return $search;
		}

		// شرط رمز نوشته (برای کاربران مهمان) را جدا نگه می‌داریم تا روی هر دو شاخه اعمال شود.
		$password = " AND ({$wpdb->posts}.post_password = '') ";
		$has_pw   = false !== strpos( $search, $password );
		if ( $has_pw ) {
			$search = str_replace( $password, '', $search );
		}
		if ( ! preg_match( '/^\s*AND\s*\(/', $search ) ) {
			return $has_pw ? $search . $password : $search;
		}

		$like = '%' . $wpdb->esc_like( $term ) . '%';
		$sub  = $wpdb->prepare(
			"SELECT tr.object_id FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			INNER JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
			WHERE tt.taxonomy IN ('book_author','book_narrator') AND t.name LIKE %s
			UNION
			SELECT pm.post_id FROM {$wpdb->postmeta} pm
			WHERE pm.meta_key IN ('_arabook_publisher','_arabook_translator','_arabook_isbn') AND pm.meta_value LIKE %s",
			$like,
			'%' . $wpdb->esc_like( arabook_to_latin_digits( $term ) ) . '%'
		);
		// « AND (X)» ← « AND ( ID IN (sub) OR (X) )»
		$search = preg_replace( '/^\s*AND\s*\(/', " AND ( {$wpdb->posts}.ID IN ( {$sub} ) OR (", $search, 1 ) . ' )';
		return $has_pw ? $search . $password : $search;
	}
}
