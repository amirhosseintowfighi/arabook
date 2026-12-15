<?php
/**
 * پشتیبانی درون‌ریز/برون‌بر CSV ووکامرس از نوع کتاب، نویسنده و گوینده.
 *
 * ستون‌های CSV:
 *   book_format   → printed یا audio
 *   book_author   → نام نویسندگان، جداشده با «|»
 *   book_narrator → نام گویندگان، جداشده با «|»
 * سایر فیلدها با ستون‌های استاندارد «Meta: _arabook_…» ووکامرس منتقل می‌شوند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Importer.
 */
class Importer {

	/**
	 * ستون‌ها.
	 *
	 * @return array<string,string>
	 */
	private function columns() {
		return array(
			'book_format'   => __( 'نوع کتاب (printed/audio)', 'arabook-core' ),
			'book_author'   => __( 'نویسندگان', 'arabook-core' ),
			'book_narrator' => __( 'گویندگان', 'arabook-core' ),
		);
	}

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_csv_product_import_mapping_options', array( $this, 'mapping_options' ) );
		add_filter( 'woocommerce_csv_product_import_mapping_default_columns', array( $this, 'default_columns' ) );
		add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'import' ), 10, 2 );
		add_filter( 'woocommerce_product_export_column_names', array( $this, 'export_columns' ) );
		add_filter( 'woocommerce_product_export_product_default_columns', array( $this, 'export_columns' ) );
		foreach ( array( 'book_format', 'book_author', 'book_narrator' ) as $taxonomy ) {
			add_filter(
				'woocommerce_product_export_product_column_' . $taxonomy,
				function ( $value, $product ) use ( $taxonomy ) {
					return $this->export_value( $product, $taxonomy );
				},
				10,
				2
			);
		}
	}

	/**
	 * گزینه‌های نگاشت.
	 *
	 * @param array $options گزینه‌ها.
	 * @return array
	 */
	public function mapping_options( $options ) {
		return array_merge( $options, $this->columns() );
	}

	/**
	 * نگاشت خودکار ستون‌های هم‌نام.
	 *
	 * @param array $columns ستون‌ها.
	 * @return array
	 */
	public function default_columns( $columns ) {
		foreach ( array( 'book_format', 'book_author', 'book_narrator' ) as $key ) {
			$columns[ $key ] = $key;
		}
		return $columns;
	}

	/**
	 * اعمال مقادیر پس از درون‌ریزی.
	 *
	 * @param \WC_Product $product محصول.
	 * @param array       $data    داده.
	 */
	public function import( $product, $data ) {
		// دسترسی کاربر پیش‌تر توسط درون‌ریز ووکامرس بررسی شده است.
		if ( ! empty( $data['book_format'] ) ) {
			$format = sanitize_key( $data['book_format'] );
			if ( in_array( $format, array( 'printed', 'audio' ), true ) ) {
				wp_set_object_terms( $product->get_id(), $format, 'book_format', false );
			}
		}
		foreach ( array( 'book_author', 'book_narrator' ) as $taxonomy ) {
			if ( empty( $data[ $taxonomy ] ) ) {
				continue;
			}
			$names = array_filter( array_map( 'sanitize_text_field', array_map( 'trim', explode( '|', (string) $data[ $taxonomy ] ) ) ) );
			if ( $names ) {
				wp_set_object_terms( $product->get_id(), $names, $taxonomy, false );
			}
		}
	}

	/**
	 * ستون‌های برون‌بری.
	 *
	 * @param array $columns ستون‌ها.
	 * @return array
	 */
	public function export_columns( $columns ) {
		return array_merge( $columns, $this->columns() );
	}

	/**
	 * مقدار ستون برون‌بری.
	 *
	 * @param \WC_Product $product  محصول.
	 * @param string      $taxonomy طبقه‌بندی.
	 * @return string
	 */
	private function export_value( $product, $taxonomy ) {
		$terms = get_the_terms( $product->get_id(), $taxonomy );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}
		$field = 'book_format' === $taxonomy ? 'slug' : 'name';
		return implode( '|', wp_list_pluck( $terms, $field ) );
	}
}
