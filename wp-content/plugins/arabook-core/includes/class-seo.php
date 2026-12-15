<?php
/**
 * سئوی پایه (عنوان، توضیح متا، canonical فهرست‌ها، noindex نشانی‌های پالایش‌شده و Open Graph)، فقط وقتی هیچ افزونه سئویی فعال نیست.
 *
 * اگر Yoast، Rank Math، AIOSEO، SEOPress، The SEO Framework یا Slim SEO فعال باشد،
 * این کلاس هیچ خروجی و جعبه‌ای اضافه نمی‌کند تا تداخل یا تگ تکراری پیش نیاید.
 * مقدارهای ذخیره‌شده در متای _arabook_seo_title و _arabook_seo_description باقی می‌مانند
 * و در صورت نیاز با ابزار درون‌ریزی افزونه سئو قابل انتقال‌اند.
 *
 * @package AraBook\Core
 */

namespace AraBook\Core;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Seo.
 */
class Seo {

	const NONCE = 'arabook_seo_nonce';

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_action( 'add_meta_boxes_product', array( $this, 'add_meta_box' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ), 25 );
		add_filter( 'pre_get_document_title', array( $this, 'document_title' ), 20 );
		add_filter( 'document_title_parts', array( $this, 'title_parts' ), 20 );
		add_filter( 'wp_robots', array( $this, 'robots' ), 20 );
		add_action( 'wp_head', array( $this, 'head_tags' ), 2 );
	}

	/**
	 * جعبه سئو در ویرایش محصول.
	 */
	public function add_meta_box() {
		if ( arabook_seo_plugin_active() ) {
			return;
		}
		add_meta_box( 'arabook-seo', __( 'سئوی محصول', 'arabook-core' ), array( $this, 'render_meta_box' ), 'product', 'normal', 'low' );
	}

	/**
	 * نمایش جعبه.
	 *
	 * @param \WP_Post $post نوشته.
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'arabook_seo_save', self::NONCE );
		$title = get_post_meta( $post->ID, '_arabook_seo_title', true );
		$desc  = get_post_meta( $post->ID, '_arabook_seo_description', true );
		?>
		<p><?php esc_html_e( 'اگر خالی بماند، عنوان محصول و توضیح کوتاه آن استفاده می‌شود. با نصب افزونه سئو (مثل Yoast یا Rank Math) این جعبه پنهان می‌شود و آن افزونه مسئول سئو خواهد بود.', 'arabook-core' ); ?></p>
		<p>
			<label for="arabook-seo-title"><strong><?php esc_html_e( 'عنوان سئو', 'arabook-core' ); ?></strong></label><br>
			<input type="text" id="arabook-seo-title" name="_arabook_seo_title" class="large-text" maxlength="70" value="<?php echo esc_attr( $title ); ?>" aria-describedby="arabook-seo-title-help">
			<span id="arabook-seo-title-help" class="description"><?php esc_html_e( 'پیشنهاد: کمتر از ۶۰ نویسه.', 'arabook-core' ); ?></span>
		</p>
		<p>
			<label for="arabook-seo-desc"><strong><?php esc_html_e( 'توضیحات متا', 'arabook-core' ); ?></strong></label><br>
			<textarea id="arabook-seo-desc" name="_arabook_seo_description" class="large-text" rows="3" maxlength="200" aria-describedby="arabook-seo-desc-help"><?php echo esc_textarea( $desc ); ?></textarea>
			<span id="arabook-seo-desc-help" class="description"><?php esc_html_e( 'پیشنهاد: ۱۲۰ تا ۱۶۰ نویسه.', 'arabook-core' ); ?></span>
		</p>
		<?php
	}

	/**
	 * ذخیره.
	 *
	 * @param \WC_Product $product محصول.
	 */
	public function save( $product ) {
		if ( arabook_seo_plugin_active() ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE ] ) ), 'arabook_seo_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}
		$title = isset( $_POST['_arabook_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['_arabook_seo_title'] ) ) : '';
		$desc  = isset( $_POST['_arabook_seo_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_arabook_seo_description'] ) ) : '';
		$product->update_meta_data( '_arabook_seo_title', mb_substr( $title, 0, 70 ) );
		$product->update_meta_data( '_arabook_seo_description', mb_substr( $desc, 0, 200 ) );
	}

	/**
	 * عنوان سند برای صفحه محصول.
	 *
	 * @param string $title عنوان.
	 * @return string
	 */
	public function document_title( $title ) {
		if ( arabook_seo_plugin_active() || ! is_singular( 'product' ) ) {
			return $title;
		}
		$custom = get_post_meta( get_queried_object_id(), '_arabook_seo_title', true );
		return $custom ? $custom : $title;
	}

	/**
	 * پارامترهای نشانی که فقط مرتب‌سازی یا پالایش‌اند و صفحه تازه‌ای نمی‌سازند.
	 *
	 * @return string[]
	 */
	protected function filter_params() {
		$params = array( 'orderby', 'order', 'book_format', 'min_price', 'max_price', 'rating_filter', 'product_view', 'add-to-cart' );
		/**
		 * فیلتر پارامترهای پالایش که باعث noindex می‌شوند.
		 *
		 * @param string[] $params نام پارامترها.
		 */
		return (array) apply_filters( 'arabook_seo_filter_params', $params );
	}

	/**
	 * آیا نشانی فعلی پالایش‌شده یا مرتب‌شده است؟
	 *
	 * @return bool
	 */
	protected function is_filtered_request() {
		if ( ! is_shop() && ! is_product_taxonomy() && ! is_tax( array( 'book_format', 'book_author', 'book_narrator' ) ) ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فقط بررسی وجود پارامتر.
		foreach ( array_keys( $_GET ) as $key ) {
			$key = sanitize_key( $key );
			if ( in_array( $key, $this->filter_params(), true ) || 0 === strpos( $key, 'filter_' ) || 0 === strpos( $key, 'query_type_' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * noindex,follow برای فهرست‌های مرتب‌شده یا پالایش‌شده (محتوای تکراری).
	 *
	 * @param array $robots دستورها.
	 * @return array
	 */
	public function robots( $robots ) {
		if ( arabook_seo_plugin_active() ) {
			return $robots;
		}
		if ( $this->is_filtered_request() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}

	/**
	 * عنوان صفحه نخست: نام سایت + شعار، یا نام سایت + «کتاب چاپی و صوتی».
	 *
	 * @param array $parts بخش‌های عنوان.
	 * @return array
	 */
	public function title_parts( $parts ) {
		if ( arabook_seo_plugin_active() || ! is_front_page() ) {
			return $parts;
		}
		if ( empty( $parts['tagline'] ) ) {
			$parts['tagline'] = __( 'فروشگاه کتاب چاپی و کتاب صوتی', 'arabook-core' );
		}
		return $parts;
	}

	/**
	 * نشانی متعارف صفحه فعلی برای فهرست‌ها (هسته وردپرس فقط برای نوشته‌ها می‌سازد).
	 *
	 * @return string
	 */
	protected function archive_url() {
		$url = '';
		if ( is_shop() ) {
			$url = wc_get_page_permalink( 'shop' );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$url  = ( $term instanceof \WP_Term ) ? get_term_link( $term ) : '';
		} elseif ( is_post_type_archive() ) {
			$url = get_post_type_archive_link( get_query_var( 'post_type' ) );
		} elseif ( is_home() && ! is_front_page() ) {
			$url = get_permalink( (int) get_option( 'page_for_posts' ) );
		}
		if ( ! $url || is_wp_error( $url ) ) {
			return '';
		}
		$paged = (int) get_query_var( 'paged' );
		if ( $paged > 1 ) {
			global $wp_rewrite;
			$url = $wp_rewrite->using_permalinks()
				? trailingslashit( $url ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $paged, 'paged' )
				: add_query_arg( 'paged', $paged, $url );
		}
		return $url;
	}

	/**
	 * نشانی صفحه فعلی برای og:url.
	 *
	 * @return string
	 */
	protected function current_url() {
		if ( is_singular() ) {
			return (string) wp_get_canonical_url();
		}
		if ( is_front_page() ) {
			return home_url( '/' );
		}
		return $this->archive_url();
	}

	/**
	 * توضیح صفحه فعلی.
	 *
	 * @return string
	 */
	protected function description() {
		$desc = '';
		if ( is_singular( 'product' ) ) {
			$id   = get_queried_object_id();
			$desc = get_post_meta( $id, '_arabook_seo_description', true );
			if ( ! $desc ) {
				$product = wc_get_product( $id );
				$desc    = $product ? $product->get_short_description() : '';
				if ( ! $desc && $product ) {
					$desc = $product->get_description();
				}
			}
		} elseif ( is_front_page() ) {
			$desc = get_bloginfo( 'description' );
			if ( ! $desc ) {
				$desc = arabook_get_option( 'footer_about', '' );
			}
		} elseif ( is_shop() ) {
			$shop = get_post( wc_get_page_id( 'shop' ) );
			$desc = $shop ? ( $shop->post_excerpt ? $shop->post_excerpt : $shop->post_content ) : '';
			if ( ! trim( wp_strip_all_tags( strip_shortcodes( (string) $desc ) ) ) ) {
				/* translators: %s: نام سایت. */
				$desc = sprintf( __( 'خرید کتاب چاپی و کتاب صوتی از %s؛ فهرست همه کتاب‌ها با امکان جست‌وجو، پالایش بر اساس قالب و مرتب‌سازی.', 'arabook-core' ), get_bloginfo( 'name' ) );
			}
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$desc = term_description();
			if ( ! trim( wp_strip_all_tags( (string) $desc ) ) && $term instanceof \WP_Term ) {
				$site = get_bloginfo( 'name' );
				switch ( $term->taxonomy ) {
					case 'book_author':
						/* translators: 1: نام نویسنده، 2: نام سایت. */
						$desc = sprintf( __( 'کتاب‌های %1$s در %2$s؛ نسخه‌های چاپی و صوتی آثار این نویسنده.', 'arabook-core' ), $term->name, $site );
						break;
					case 'book_narrator':
						/* translators: 1: نام گوینده، 2: نام سایت. */
						$desc = sprintf( __( 'کتاب‌های صوتی با صدای %1$s در %2$s.', 'arabook-core' ), $term->name, $site );
						break;
					case 'book_format':
						/* translators: 1: نام قالب (مثل کتاب صوتی)، 2: نام سایت. */
						$desc = sprintf( __( 'همه کتاب‌های موجود در قالب «%1$s» در %2$s.', 'arabook-core' ), $term->name, $site );
						break;
					default:
						/* translators: 1: نام دسته، 2: نام سایت. */
						$desc = sprintf( __( 'خرید کتاب‌های دسته «%1$s» از %2$s؛ نسخه‌های چاپی و صوتی.', 'arabook-core' ), $term->name, $site );
				}
			}
		} elseif ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post && ! post_password_required( $post ) ) {
				$desc = $post->post_excerpt ? $post->post_excerpt : strip_shortcodes( $post->post_content );
			}
		}
		$desc = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $desc ) ) );
		if ( mb_strlen( $desc ) > 160 ) {
			$desc = rtrim( mb_substr( $desc, 0, 157 ) ) . '…';
		}
		/**
		 * فیلتر توضیح متا.
		 *
		 * @param string $desc توضیح.
		 */
		return (string) apply_filters( 'arabook_meta_description', $desc );
	}

	/**
	 * تصویر اشتراک‌گذاری.
	 *
	 * @return string
	 */
	protected function share_image() {
		$img = '';
		if ( is_singular() && has_post_thumbnail( get_queried_object_id() ) ) {
			$img = get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
		} elseif ( is_tax( 'product_cat' ) ) {
			$thumb = (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true );
			$img   = $thumb ? wp_get_attachment_image_url( $thumb, 'large' ) : '';
		}
		if ( ! $img ) {
			$logo = (int) get_theme_mod( 'custom_logo' );
			$img  = $logo ? wp_get_attachment_image_url( $logo, 'full' ) : get_site_icon_url( 512 );
		}
		/**
		 * فیلتر تصویر پیش‌فرض اشتراک‌گذاری (og:image).
		 *
		 * @param string $img نشانی تصویر.
		 */
		return (string) apply_filters( 'arabook_og_image', (string) $img );
	}

	/**
	 * خروجی head: description، canonical فهرست‌ها و Open Graph.
	 */
	public function head_tags() {
		if ( arabook_seo_plugin_active() || is_404() || is_search() ) {
			return;
		}
		$desc = $this->description();
		if ( '' !== $desc ) {
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}

		$filtered = $this->is_filtered_request();
		if ( ! is_singular() && ! $filtered ) {
			$canonical = $this->archive_url();
			if ( $canonical ) {
				echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
			}
		}

		$url = $this->current_url();
		if ( ! $url || $filtered ) {
			return;
		}
		$is_product = is_singular( 'product' );
		$og         = array(
			'og:locale'      => 'fa_IR',
			'og:type'        => $is_product ? 'product' : ( is_singular( 'post' ) ? 'article' : 'website' ),
			'og:site_name'   => get_bloginfo( 'name' ),
			'og:title'       => wp_get_document_title(),
			'og:description' => $desc,
			'og:url'         => $url,
			'og:image'       => $this->share_image(),
		);
		if ( $is_product ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product && '' !== $product->get_price() ) {
				$og['product:price:amount']   = wc_format_decimal( wc_get_price_to_display( $product ), wc_get_price_decimals() );
				$og['product:price:currency'] = get_woocommerce_currency();
				$og['product:availability']   = $product->is_in_stock() ? 'in stock' : 'out of stock';
			}
		}
		foreach ( $og as $property => $content ) {
			if ( '' === (string) $content ) {
				continue;
			}
			$value = 'og:url' === $property || 'og:image' === $property ? esc_url( $content ) : esc_attr( html_entity_decode( (string) $content, ENT_QUOTES, 'UTF-8' ) );
			echo '<meta property="' . esc_attr( $property ) . '" content="' . $value . '">' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- بالا escape شده.
		}
		echo '<meta name="twitter:card" content="' . ( $og['og:image'] ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	}
}
