<?php
/**
 * نمایش اطلاعات کتاب در فروشگاه (کارت محصول و صفحه محصول) با هوک‌های استاندارد ووکامرس.
 *
 * هیچ قالب ووکامرسی بازنویسی نمی‌شود تا با به‌روزرسانی ووکامرس قالب‌ها قدیمی نشوند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

use AraBook\Core\Admin\Product_Data;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Product_Display.
 */
class Product_Display {

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		// کارت محصول.
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'loop_badges' ), 15 );
		add_action( 'woocommerce_after_shop_loop_item_title', array( $this, 'loop_author' ), 4 );

		// صفحه محصول.
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_byline' ), 6 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_key_facts' ), 25 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_sample' ), 26 );
		add_filter( 'woocommerce_product_tabs', array( $this, 'tabs' ) );

		// متن جایگزین جلد.
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'cover_alt' ), 10, 2 );
		add_filter( 'woocommerce_single_product_image_thumbnail_html', array( $this, 'gallery_alt' ), 10, 2 );
	}

	/**
	 * برچسب نوع کتاب و ناموجود روی کارت.
	 */
	public function loop_badges() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$badges = array();
		if ( arabook_is_audiobook( $product ) ) {
			$badges[] = '<span class="arabook-badge arabook-badge--audio">' . esc_html__( 'کتاب صوتی', 'arabook-core' ) . '</span>';
		}
		if ( ! $product->is_in_stock() ) {
			$badges[] = '<span class="arabook-badge arabook-badge--oos">' . esc_html__( 'ناموجود', 'arabook-core' ) . '</span>';
		}
		if ( $badges ) {
			echo '<span class="arabook-badges">' . implode( '', $badges ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- اجزا escape شده‌اند.
		}
	}

	/**
	 * نام نویسنده زیر عنوان کارت (بدون پیوند، چون کل کارت پیوند است).
	 */
	public function loop_author() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$authors = arabook_get_people_list( $product->get_id(), false );
		if ( $authors ) {
			echo '<p class="arabook-loop-author"><span class="screen-reader-text">' . esc_html__( 'نویسنده:', 'arabook-core' ) . ' </span>' . $authors . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escape در تابع.
		}
	}

	/**
	 * خط «نوشته / ترجمه / گوینده» زیر عنوان محصول.
	 */
	public function single_byline() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$parts   = array();
		$authors = arabook_get_people_list( $product->get_id() );
		if ( $authors ) {
			$parts[] = '<span>' . esc_html__( 'نوشته', 'arabook-core' ) . ' ' . $authors . '</span>';
		}
		$translator = $product->get_meta( '_arabook_translator' );
		if ( $translator ) {
			$parts[] = '<span>' . esc_html__( 'ترجمه', 'arabook-core' ) . ' ' . esc_html( $translator ) . '</span>';
		}
		if ( arabook_is_audiobook( $product ) ) {
			$narrators = arabook_get_people_list( $product->get_id(), true, 'book_narrator' );
			if ( $narrators ) {
				$parts[] = '<span>' . esc_html__( 'با صدای', 'arabook-core' ) . ' ' . $narrators . '</span>';
			}
		}
		if ( $parts ) {
			echo '<p class="arabook-byline">' . implode( '<span class="arabook-sep" aria-hidden="true">·</span>', $parts ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- اجزا escape شده‌اند.
		}
	}

	/**
	 * ردیف‌های مشخصات کتاب.
	 *
	 * @param \WC_Product $product محصول.
	 * @return array<string,array{label:string,value:string}> مقدارها HTML امن هستند.
	 */
	public static function spec_rows( $product ) {
		$id   = $product->get_id();
		$type = arabook_get_book_type( $product );
		$rows = array();

		if ( $type ) {
			$rows['format'] = array(
				'label' => __( 'نوع', 'arabook-core' ),
				'value' => esc_html( 'audio' === $type ? __( 'کتاب صوتی', 'arabook-core' ) : __( 'کتاب چاپی', 'arabook-core' ) ),
			);
		}
		$authors = arabook_get_people_list( $id );
		if ( $authors ) {
			$rows['author'] = array( 'label' => __( 'نویسنده', 'arabook-core' ), 'value' => $authors );
		}
		$text_meta = array(
			'_arabook_translator' => __( 'مترجم', 'arabook-core' ),
			'_arabook_publisher'  => __( 'ناشر', 'arabook-core' ),
		);
		foreach ( $text_meta as $key => $label ) {
			$value = $product->get_meta( $key );
			if ( '' !== (string) $value ) {
				$rows[ $key ] = array( 'label' => $label, 'value' => esc_html( $value ) );
			}
		}
		$year = $product->get_meta( '_arabook_publish_year' );
		if ( $year ) {
			$rows['year'] = array( 'label' => __( 'سال انتشار', 'arabook-core' ), 'value' => esc_html( arabook_display_number( $year ) ) );
		}

		if ( 'audio' === $type ) {
			$kind  = $product->get_meta( '_arabook_audio_kind' );
			$kinds = Product_Data::audio_kinds();
			if ( isset( $kinds[ $kind ] ) ) {
				$rows['audio_kind'] = array( 'label' => __( 'نوع اجرا', 'arabook-core' ), 'value' => esc_html( $kinds[ $kind ] ) );
			}
			$narrators = arabook_get_people_list( $id, true, 'book_narrator' );
			if ( $narrators ) {
				$rows['narrators'] = array( 'label' => __( 'گویندگان', 'arabook-core' ), 'value' => $narrators );
			}
			$duration = arabook_format_duration( (int) $product->get_meta( '_arabook_duration' ) );
			if ( $duration ) {
				$rows['duration'] = array( 'label' => __( 'مدت زمان', 'arabook-core' ), 'value' => esc_html( $duration ) );
			}
			$chapters = $product->get_meta( '_arabook_chapters' );
			if ( 'chaptered' === $kind && is_array( $chapters ) && $chapters ) {
				$rows['chapters'] = array( 'label' => __( 'تعداد فصل', 'arabook-core' ), 'value' => esc_html( arabook_display_number( count( $chapters ) ) ) );
			}
		} elseif ( 'printed' === $type ) {
			$pages = $product->get_meta( '_arabook_pages' );
			if ( $pages ) {
				$rows['pages'] = array( 'label' => __( 'تعداد صفحات', 'arabook-core' ), 'value' => esc_html( arabook_display_number( $pages ) ) );
			}
			$sizes = Product_Data::book_sizes();
			$size  = $product->get_meta( '_arabook_book_size' );
			if ( $size && isset( $sizes[ $size ] ) ) {
				$rows['size'] = array( 'label' => __( 'قطع', 'arabook-core' ), 'value' => esc_html( $sizes[ $size ] ) );
			}
			$covers = Product_Data::cover_types();
			$cover  = $product->get_meta( '_arabook_cover_type' );
			if ( $cover && isset( $covers[ $cover ] ) ) {
				$rows['cover'] = array( 'label' => __( 'نوع جلد', 'arabook-core' ), 'value' => esc_html( $covers[ $cover ] ) );
			}
			$isbn = $product->get_meta( '_arabook_isbn' );
			if ( $isbn ) {
				$rows['isbn'] = array( 'label' => __( 'شابک', 'arabook-core' ), 'value' => '<bdi dir="ltr">' . esc_html( $isbn ) . '</bdi>' );
			}
		}

		/**
		 * فیلتر ردیف‌های مشخصات کتاب. مقدار هر ردیف باید HTML امن باشد.
		 *
		 * @param array       $rows    ردیف‌ها.
		 * @param \WC_Product $product محصول.
		 */
		return apply_filters( 'arabook_book_spec_rows', $rows, $product );
	}

	/**
	 * خلاصه مشخصات کلیدی در کنار دکمه خرید.
	 */
	public function single_key_facts() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$rows = self::spec_rows( $product );
		$keys = array( 'format', 'audio_kind', 'duration', 'chapters', 'pages', 'size', '_arabook_publisher' );
		$show = array_intersect_key( $rows, array_flip( $keys ) );
		if ( ! $show ) {
			return;
		}
		echo '<dl class="arabook-key-facts">';
		foreach ( $show as $key => $row ) {
			printf(
				'<div class="arabook-key-facts__item arabook-key-facts__item--%1$s"><dt>%2$s</dt><dd>%3$s</dd></div>',
				esc_attr( sanitize_html_class( $key ) ),
				esc_html( $row['label'] ),
				$row['value'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- در spec_rows escape شده.
			);
		}
		echo '</dl>';
	}

	/**
	 * پخش‌کننده نمونه صوتی عمومی.
	 */
	public function single_sample() {
		global $product;
		if ( ! $product instanceof \WC_Product || ! arabook_is_audiobook( $product ) ) {
			return;
		}
		$sample = absint( $product->get_meta( '_arabook_sample_audio' ) );
		if ( ! $sample || ! wp_attachment_is( 'audio', $sample ) ) {
			return;
		}
		$url  = wp_get_attachment_url( $sample );
		$mime = get_post_mime_type( $sample );
		if ( ! $url ) {
			return;
		}
		?>
		<figure class="arabook-sample">
			<figcaption><?php esc_html_e( 'پیش‌شنود', 'arabook-core' ); ?></figcaption>
			<audio controls preload="none" controlsList="nodownload">
				<source src="<?php echo esc_url( $url ); ?>" type="<?php echo esc_attr( $mime ); ?>">
				<?php esc_html_e( 'مرورگر شما از پخش صوت پشتیبانی نمی‌کند.', 'arabook-core' ); ?>
			</audio>
		</figure>
		<?php
	}

	/**
	 * تب‌های «مشخصات کتاب» و «فهرست فصل‌ها».
	 *
	 * @param array $tabs تب‌ها.
	 * @return array
	 */
	public function tabs( $tabs ) {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return $tabs;
		}
		if ( self::spec_rows( $product ) ) {
			$tabs['arabook_specs'] = array(
				'title'    => __( 'مشخصات کتاب', 'arabook-core' ),
				'priority' => 15,
				'callback' => array( $this, 'render_specs_tab' ),
			);
		}
		$chapters = $product->get_meta( '_arabook_chapters' );
		if ( arabook_is_audiobook( $product ) && 'chaptered' === $product->get_meta( '_arabook_audio_kind' ) && is_array( $chapters ) && $chapters ) {
			$tabs['arabook_chapters'] = array(
				'title'    => __( 'فهرست فصل‌ها', 'arabook-core' ),
				'priority' => 16,
				'callback' => array( $this, 'render_chapters_tab' ),
			);
		}
		return $tabs;
	}

	/**
	 * محتوای تب مشخصات.
	 */
	public function render_specs_tab() {
		global $product;
		$rows = self::spec_rows( $product );
		echo '<h2>' . esc_html__( 'مشخصات کتاب', 'arabook-core' ) . '</h2>';
		echo '<table class="woocommerce-product-attributes shop_attributes arabook-specs"><tbody>';
		foreach ( $rows as $row ) {
			printf(
				'<tr><th scope="row">%1$s</th><td>%2$s</td></tr>',
				esc_html( $row['label'] ),
				$row['value'] // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- در spec_rows escape شده.
			);
		}
		echo '</tbody></table>';
	}

	/**
	 * محتوای تب فصل‌ها (همراه با پیوند دریافت برای خریداران).
	 */
	public function render_chapters_tab() {
		global $product;
		$chapters = $product->get_meta( '_arabook_chapters' );
		$links    = Audio_Delivery::customer_download_links( $product->get_id() );

		echo '<h2>' . esc_html__( 'فهرست فصل‌ها', 'arabook-core' ) . '</h2>';
		if ( $links ) {
			echo '<p class="arabook-chapters-owned">' . esc_html__( 'این کتاب را خریده‌اید؛ فایل هر فصل از همین فهرست یا از «حساب کاربری ← دانلودها» در دسترس است.', 'arabook-core' ) . '</p>';
		}
		echo '<ol class="arabook-chapters-list">';
		foreach ( $chapters as $chapter ) {
			$title    = $chapter['title'] ?? '';
			$minutes  = (int) ( $chapter['minutes'] ?? 0 );
			$download = $chapter['download_id'] ?? '';
			echo '<li class="arabook-chapter">';
			echo '<span class="arabook-chapter__title">' . esc_html( $title ) . '</span>';
			if ( $minutes ) {
				echo ' <span class="arabook-chapter__duration">' . esc_html( arabook_format_duration( $minutes ) ) . '</span>';
			}
			if ( $download && isset( $links[ $download ] ) ) {
				printf(
					' <a class="arabook-chapter__download" href="%1$s">%2$s<span class="screen-reader-text"> %3$s</span></a>',
					esc_url( $links[ $download ] ),
					esc_html__( 'دریافت', 'arabook-core' ),
					esc_html( $title )
				);
			}
			echo '</li>';
		}
		echo '</ol>';
	}

	/**
	 * متن جایگزین پیش‌فرض برای تصویر جلد وقتی alt خالی است.
	 *
	 * @param array    $attr       ویژگی‌ها.
	 * @param \WP_Post $attachment پیوست.
	 * @return array
	 */
	public function cover_alt( $attr, $attachment ) {
		if ( ! empty( $attr['alt'] ) ) {
			return $attr;
		}
		global $product;
		if ( $product instanceof \WC_Product && (int) $product->get_image_id() === (int) $attachment->ID ) {
			/* translators: %s: نام کتاب */
			$attr['alt'] = sprintf( __( 'جلد کتاب %s', 'arabook-core' ), $product->get_name() );
		}
		return $attr;
	}

	/**
	 * alt خالی در گالری صفحه محصول.
	 *
	 * @param string $html          HTML.
	 * @param int    $attachment_id شناسه.
	 * @return string
	 */
	public function gallery_alt( $html, $attachment_id ) {
		global $product;
		if ( ! $product instanceof \WC_Product || false === strpos( $html, 'alt=""' ) ) {
			return $html;
		}
		/* translators: %s: نام کتاب */
		$alt = sprintf( __( 'جلد کتاب %s', 'arabook-core' ), $product->get_name() );
		return preg_replace( '/alt=""/', 'alt="' . esc_attr( $alt ) . '"', $html, 1 );
	}
}
