<?php
/**
 * طبقه‌بندی‌های کتاب: نوع کتاب، نویسنده، گوینده.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Taxonomies.
 */
class Taxonomies {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register' ), 5 );
		add_action( 'init', array( $this, 'maybe_upgrade' ), 20 );
	}

	/**
	 * ثبت طبقه‌بندی‌ها روی نوع‌نوشته product.
	 */
	public function register() {
		register_taxonomy(
			'book_format',
			array( 'product' ),
			array(
				'labels'             => array(
					'name'          => __( 'نوع کتاب', 'arabook-core' ),
					'singular_name' => __( 'نوع کتاب', 'arabook-core' ),
					'menu_name'     => __( 'نوع کتاب', 'arabook-core' ),
					'all_items'     => __( 'همه انواع', 'arabook-core' ),
					'edit_item'     => __( 'ویرایش نوع', 'arabook-core' ),
				),
				'public'             => true,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => false, // نوع کتاب از تب «اطلاعات کتاب» انتخاب می‌شود.
				'meta_box_cb'        => false,
				'show_admin_column'  => true,
				'show_in_rest'       => true,
				'show_tagcloud'      => false,
				'query_var'          => 'book_format',
				'rewrite'            => array(
					'slug'       => 'format',
					'with_front' => false,
				),
				'capabilities'       => array(
					'manage_terms' => 'manage_product_terms',
					'edit_terms'   => 'do_not_allow', // دو اصطلاح ثابت؛ ویرایش نام از طریق کد/ترجمه.
					'delete_terms' => 'do_not_allow',
					'assign_terms' => 'edit_products',
				),
			)
		);

		register_taxonomy(
			'book_author',
			array( 'product' ),
			array(
				'labels'            => array(
					'name'                       => __( 'نویسندگان', 'arabook-core' ),
					'singular_name'              => __( 'نویسنده', 'arabook-core' ),
					'menu_name'                  => __( 'نویسندگان', 'arabook-core' ),
					'search_items'               => __( 'جست‌وجوی نویسنده', 'arabook-core' ),
					'all_items'                  => __( 'همه نویسندگان', 'arabook-core' ),
					'edit_item'                  => __( 'ویرایش نویسنده', 'arabook-core' ),
					'view_item'                  => __( 'مشاهده نویسنده', 'arabook-core' ),
					'update_item'                => __( 'به‌روزرسانی نویسنده', 'arabook-core' ),
					'add_new_item'               => __( 'افزودن نویسنده تازه', 'arabook-core' ),
					'new_item_name'              => __( 'نام نویسنده تازه', 'arabook-core' ),
					'separate_items_with_commas' => __( 'نویسندگان را با ویرگول لاتین (,) جدا کنید', 'arabook-core' ),
					'add_or_remove_items'        => __( 'افزودن یا حذف نویسنده', 'arabook-core' ),
					'choose_from_most_used'      => __( 'انتخاب از نویسندگان پرکاربرد', 'arabook-core' ),
					'not_found'                  => __( 'نویسنده‌ای پیدا نشد.', 'arabook-core' ),
					'back_to_items'              => __( '← بازگشت به نویسندگان', 'arabook-core' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => 'book_author',
				'rewrite'           => array(
					'slug'       => 'writer',
					'with_front' => false,
				),
				'capabilities'      => array(
					'manage_terms' => 'manage_product_terms',
					'edit_terms'   => 'edit_product_terms',
					'delete_terms' => 'delete_product_terms',
					'assign_terms' => 'assign_product_terms',
				),
			)
		);

		register_taxonomy(
			'book_narrator',
			array( 'product' ),
			array(
				'labels'            => array(
					'name'                       => __( 'گویندگان', 'arabook-core' ),
					'singular_name'              => __( 'گوینده', 'arabook-core' ),
					'menu_name'                  => __( 'گویندگان', 'arabook-core' ),
					'search_items'               => __( 'جست‌وجوی گوینده', 'arabook-core' ),
					'all_items'                  => __( 'همه گویندگان', 'arabook-core' ),
					'edit_item'                  => __( 'ویرایش گوینده', 'arabook-core' ),
					'view_item'                  => __( 'مشاهده گوینده', 'arabook-core' ),
					'update_item'                => __( 'به‌روزرسانی گوینده', 'arabook-core' ),
					'add_new_item'               => __( 'افزودن گوینده تازه', 'arabook-core' ),
					'new_item_name'              => __( 'نام گوینده تازه', 'arabook-core' ),
					'separate_items_with_commas' => __( 'گویندگان را با ویرگول لاتین (,) جدا کنید', 'arabook-core' ),
					'add_or_remove_items'        => __( 'افزودن یا حذف گوینده', 'arabook-core' ),
					'choose_from_most_used'      => __( 'انتخاب از گویندگان پرکاربرد', 'arabook-core' ),
					'not_found'                  => __( 'گوینده‌ای پیدا نشد.', 'arabook-core' ),
					'back_to_items'              => __( '← بازگشت به گویندگان', 'arabook-core' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_ui'           => true,
				'show_admin_column' => false,
				'show_in_rest'      => true,
				'query_var'         => 'book_narrator',
				'rewrite'           => array(
					'slug'       => 'narrator',
					'with_front' => false,
				),
				'capabilities'      => array(
					'manage_terms' => 'manage_product_terms',
					'edit_terms'   => 'edit_product_terms',
					'delete_terms' => 'delete_product_terms',
					'assign_terms' => 'assign_product_terms',
				),
			)
		);
	}

	/**
	 * ساخت دو اصطلاح ثابت «کتاب» (نامک printed) و «کتاب صوتی» (نامک audio).
	 */
	public function ensure_format_terms() {
		$terms = array(
			'printed' => __( 'کتاب', 'arabook-core' ),
			'audio'   => __( 'کتاب صوتی', 'arabook-core' ),
		);
		foreach ( $terms as $slug => $name ) {
			if ( ! term_exists( $slug, 'book_format' ) ) {
				wp_insert_term( $name, 'book_format', array( 'slug' => $slug ) );
			}
		}

		// نام قدیمی «کتاب چاپی» به «کتاب» تغییر می‌کند؛ اگر مدیر نام را دستی عوض کرده باشد، دست نمی‌خورد.
		// نامک (printed) و نشانی /format/printed/ ثابت می‌مانند.
		$printed = get_term_by( 'slug', 'printed', 'book_format' );
		if ( $printed && 'کتاب چاپی' === $printed->name ) {
			wp_update_term( $printed->term_id, 'book_format', array( 'name' => $terms['printed'] ) );
		}
	}

	/**
	 * اطمینان از وجود اصطلاحات پس از به‌روزرسانی افزونه.
	 */
	public function maybe_upgrade() {
		if ( get_option( 'arabook_core_version' ) !== ARABOOK_CORE_VERSION ) {
			$this->ensure_format_terms();
			update_option( 'arabook_core_version', ARABOOK_CORE_VERSION );
			flush_rewrite_rules( false );
		}
	}
}
