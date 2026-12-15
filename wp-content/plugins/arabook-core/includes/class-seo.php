<?php
/**
 * عنوان و توضیحات سئوی ساده برای محصولات، فقط وقتی هیچ افزونه سئویی فعال نیست.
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
		add_action( 'wp_head', array( $this, 'meta_description' ), 2 );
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
	 * متای description برای محصول، دسته‌بندی و طبقه‌بندی‌های کتاب.
	 */
	public function meta_description() {
		if ( arabook_seo_plugin_active() ) {
			return;
		}
		$desc = '';
		if ( is_singular( 'product' ) ) {
			$id   = get_queried_object_id();
			$desc = get_post_meta( $id, '_arabook_seo_description', true );
			if ( ! $desc ) {
				$product = wc_get_product( $id );
				$desc    = $product ? $product->get_short_description() : '';
			}
		} elseif ( is_tax( array( 'product_cat', 'product_tag', 'book_author', 'book_narrator', 'book_format' ) ) ) {
			$desc = term_description();
		} elseif ( is_front_page() ) {
			$desc = get_bloginfo( 'description' );
		}
		$desc = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( (string) $desc ) ) );
		if ( '' === $desc ) {
			return;
		}
		if ( mb_strlen( $desc ) > 160 ) {
			$desc = rtrim( mb_substr( $desc, 0, 157 ) ) . '…';
		}
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
}
