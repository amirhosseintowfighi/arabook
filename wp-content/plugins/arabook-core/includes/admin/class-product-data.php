<?php
/**
 * فیلدهای اختصاصی کتاب در صفحه ویرایش محصول ووکامرس.
 *
 * ذخیره‌سازی:
 * - نوع کتاب: طبقه‌بندی book_format (printed|audio)
 * - نویسنده/گوینده: طبقه‌بندی‌های book_author و book_narrator (جعبه کناری استاندارد وردپرس)
 * - سایر فیلدها: متای محصول با پیشوند _arabook_ از طریق CRUD ووکامرس (سازگار با HPOS و کش)
 *
 * @package AraBook\Core
 */

namespace AraBook\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * کلاس Product_Data.
 */
class Product_Data {

	const NONCE_ACTION = 'arabook_save_product';
	const NONCE_NAME   = 'arabook_product_nonce';
	const MAX_CHAPTERS = 300;

	/**
	 * قطع‌های رایج کتاب در ایران.
	 *
	 * @return array<string,string>
	 */
	public static function book_sizes() {
		return array(
			''        => __( '— انتخاب کنید —', 'arabook-core' ),
			'jibi'    => __( 'جیبی', 'arabook-core' ),
			'paltoyi' => __( 'پالتویی', 'arabook-core' ),
			'roghei'  => __( 'رقعی', 'arabook-core' ),
			'vaziri'  => __( 'وزیری', 'arabook-core' ),
			'kheshti' => __( 'خشتی', 'arabook-core' ),
			'rahli'   => __( 'رحلی', 'arabook-core' ),
			'other'   => __( 'سایر', 'arabook-core' ),
		);
	}

	/**
	 * انواع جلد.
	 *
	 * @return array<string,string>
	 */
	public static function cover_types() {
		return array(
			''          => __( '— انتخاب کنید —', 'arabook-core' ),
			'paperback' => __( 'شومیز (جلد نرم)', 'arabook-core' ),
			'hardcover' => __( 'گالینگور (جلد سخت)', 'arabook-core' ),
		);
	}

	/**
	 * انواع کتاب صوتی.
	 *
	 * @return array<string,string>
	 */
	public static function audio_kinds() {
		return array(
			'dramatic'  => __( 'نمایشی‌رادیویی', 'arabook-core' ),
			'chaptered' => __( 'فصل‌بندی‌شده', 'arabook-core' ),
		);
	}

	/**
	 * ثبت هوک‌ها.
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'restrict_manage_posts', array( $this, 'list_filter' ) );
		add_action( 'add_meta_boxes_product', array( $this, 'tweak_meta_boxes' ) );
	}

	/**
	 * افزودن تب «اطلاعات کتاب».
	 *
	 * @param array $tabs تب‌ها.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		$tabs['arabook_book'] = array(
			'label'    => __( 'اطلاعات کتاب', 'arabook-core' ),
			'target'   => 'arabook_book_data',
			'class'    => array(),
			'priority' => 5,
		);
		return $tabs;
	}

	/**
	 * عنوان جعبه‌های طبقه‌بندی را روشن‌تر می‌کند.
	 */
	public function tweak_meta_boxes() {
		global $wp_meta_boxes;
		if ( isset( $wp_meta_boxes['product']['side']['core']['tagsdiv-book_author'] ) ) {
			$wp_meta_boxes['product']['side']['core']['tagsdiv-book_author']['title'] = __( 'نویسنده(ها) — الزامی', 'arabook-core' );
		}
		if ( isset( $wp_meta_boxes['product']['side']['core']['tagsdiv-book_narrator'] ) ) {
			$wp_meta_boxes['product']['side']['core']['tagsdiv-book_narrator']['title'] = __( 'گوینده(ها) — ویژه کتاب صوتی', 'arabook-core' );
		}
	}

	/**
	 * بارگذاری اسکریپت و استایل مدیریت.
	 *
	 * @param string $hook صفحه جاری.
	 */
	public function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || 'product' !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'arabook-admin', ARABOOK_CORE_URL . 'assets/css/admin.css', array(), ARABOOK_CORE_VERSION );
		wp_enqueue_script( 'arabook-admin', ARABOOK_CORE_URL . 'assets/js/admin-product.js', array( 'jquery', 'wc-admin-meta-boxes' ), ARABOOK_CORE_VERSION, true );
		wp_localize_script(
			'arabook-admin',
			'arabookAdmin',
			array(
				'chooseAudio'   => __( 'انتخاب فایل نمونه صوتی', 'arabook-core' ),
				'useAudio'      => __( 'استفاده از این فایل', 'arabook-core' ),
				'confirmRemove' => __( 'این فصل حذف شود؟', 'arabook-core' ),
			)
		);
	}

	/**
	 * فیلتر فهرست محصولات بر اساس نوع کتاب.
	 *
	 * @param string $post_type نوع نوشته.
	 */
	public function list_filter( $post_type ) {
		if ( 'product' !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- فیلتر فقط‌خواندنی فهرست.
		$current = isset( $_GET['book_format'] ) ? sanitize_key( wp_unslash( $_GET['book_format'] ) ) : '';
		echo '<label for="arabook-filter-format" class="screen-reader-text">' . esc_html__( 'فیلتر بر اساس نوع کتاب', 'arabook-core' ) . '</label>';
		echo '<select name="book_format" id="arabook-filter-format">';
		echo '<option value="">' . esc_html__( 'همه انواع کتاب', 'arabook-core' ) . '</option>';
		echo '<option value="printed" ' . selected( $current, 'printed', false ) . '>' . esc_html__( 'کتاب چاپی', 'arabook-core' ) . '</option>';
		echo '<option value="audio" ' . selected( $current, 'audio', false ) . '>' . esc_html__( 'کتاب صوتی', 'arabook-core' ) . '</option>';
		echo '</select>';
	}

	/**
	 * نمایش پنل «اطلاعات کتاب».
	 */
	public function render_panel() {
		global $product_object;
		$product = $product_object instanceof \WC_Product ? $product_object : null;
		$id      = $product ? $product->get_id() : 0;
		$type    = $id ? arabook_get_book_type( $id ) : '';
		$meta    = static function ( $key ) use ( $product ) {
			return $product ? $product->get_meta( $key, true ) : '';
		};

		$delivery  = arabook_get_option( 'audio_delivery' );
		$chapters  = $meta( '_arabook_chapters' );
		$chapters  = is_array( $chapters ) ? $chapters : array();
		$downloads = $product ? $product->get_downloads() : array();
		$sample_id = absint( $meta( '_arabook_sample_audio' ) );
		?>
		<div id="arabook_book_data" class="panel woocommerce_options_panel hidden arabook-book-panel">
			<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME ); ?>

			<div class="options_group">
				<fieldset class="form-field arabook-type-field">
					<legend><?php esc_html_e( 'نوع کتاب', 'arabook-core' ); ?> <span class="required" aria-hidden="true">*</span></legend>
					<label><input type="radio" name="arabook_book_type" value="printed" <?php checked( $type, 'printed' ); ?> required> <?php esc_html_e( 'کتاب چاپی', 'arabook-core' ); ?></label>
					<label><input type="radio" name="arabook_book_type" value="audio" <?php checked( $type, 'audio' ); ?>> <?php esc_html_e( 'کتاب صوتی', 'arabook-core' ); ?></label>
					<span class="description"><?php esc_html_e( 'کتاب صوتی به‌طور خودکار «مجازی» (بدون ارسال پستی) و کتاب چاپی «فیزیکی» ذخیره می‌شود.', 'arabook-core' ); ?></span>
				</fieldset>
				<p class="form-field arabook-note">
					<?php esc_html_e( 'نویسنده‌ها را در جعبه «نویسنده(ها)» در ستون کناری وارد کنید. جلد کتاب همان «تصویر محصول» است و قیمت در تب «همگانی».', 'arabook-core' ); ?>
				</p>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'    => '_arabook_publisher',
						'label' => __( 'ناشر', 'arabook-core' ),
						'value' => $meta( '_arabook_publisher' ),
					)
				);
				woocommerce_wp_text_input(
					array(
						'id'    => '_arabook_translator',
						'label' => __( 'مترجم', 'arabook-core' ),
						'value' => $meta( '_arabook_translator' ),
					)
				);
				woocommerce_wp_text_input(
					array(
						'id'                => '_arabook_publish_year',
						'label'             => __( 'سال انتشار', 'arabook-core' ),
						'type'              => 'number',
						'value'             => $meta( '_arabook_publish_year' ),
						'description'       => __( 'سال شمسی یا میلادی، مانند ۱۴۰۳.', 'arabook-core' ),
						'desc_tip'          => true,
						'custom_attributes' => array(
							'min'  => '1300',
							'max'  => '2100',
							'step' => '1',
						),
					)
				);
				?>
			</div>

			<div class="options_group arabook-show-printed">
				<h4 class="arabook-group-title"><?php esc_html_e( 'مشخصات کتاب چاپی', 'arabook-core' ); ?></h4>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'          => '_arabook_isbn',
						'label'       => __( 'شابک (ISBN)', 'arabook-core' ),
						'value'       => $meta( '_arabook_isbn' ),
						'description' => __( '۱۰ یا ۱۳ رقمی؛ رقم کنترل بررسی می‌شود.', 'arabook-core' ),
						'desc_tip'    => true,
						'custom_attributes' => array( 'dir' => 'ltr', 'inputmode' => 'numeric' ),
					)
				);
				woocommerce_wp_text_input(
					array(
						'id'                => '_arabook_pages',
						'label'             => __( 'تعداد صفحات', 'arabook-core' ),
						'type'              => 'number',
						'value'             => $meta( '_arabook_pages' ),
						'custom_attributes' => array(
							'min'  => '1',
							'max'  => '20000',
							'step' => '1',
						),
					)
				);
				woocommerce_wp_select(
					array(
						'id'      => '_arabook_cover_type',
						'label'   => __( 'نوع جلد', 'arabook-core' ),
						'value'   => $meta( '_arabook_cover_type' ),
						'options' => self::cover_types(),
					)
				);
				woocommerce_wp_select(
					array(
						'id'      => '_arabook_book_size',
						'label'   => __( 'قطع', 'arabook-core' ),
						'value'   => $meta( '_arabook_book_size' ),
						'options' => self::book_sizes(),
					)
				);
				?>
				<p class="form-field arabook-note"><?php esc_html_e( 'وزن و ابعاد بسته برای محاسبه هزینه ارسال در تب «حمل و نقل» وارد می‌شود. موجودی انبار در تب «انبار».', 'arabook-core' ); ?></p>
			</div>

			<div class="options_group arabook-show-audio">
				<h4 class="arabook-group-title"><?php esc_html_e( 'مشخصات کتاب صوتی', 'arabook-core' ); ?></h4>
				<fieldset class="form-field">
					<legend><?php esc_html_e( 'نوع کتاب صوتی', 'arabook-core' ); ?> <span class="required" aria-hidden="true">*</span></legend>
					<?php foreach ( self::audio_kinds() as $kind => $label ) : ?>
						<label><input type="radio" name="_arabook_audio_kind" value="<?php echo esc_attr( $kind ); ?>" <?php checked( $meta( '_arabook_audio_kind' ), $kind ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'                => '_arabook_duration',
						'label'             => __( 'مدت زمان (دقیقه)', 'arabook-core' ),
						'type'              => 'number',
						'value'             => $meta( '_arabook_duration' ),
						'description'       => __( 'برای نوع فصل‌بندی‌شده اگر خالی بماند، از جمع مدت فصل‌ها محاسبه می‌شود.', 'arabook-core' ),
						'desc_tip'          => true,
						'custom_attributes' => array(
							'min'  => '1',
							'max'  => '20000',
							'step' => '1',
						),
					)
				);
				?>
				<p class="form-field arabook-sample-field">
					<label for="_arabook_sample_audio_button"><?php esc_html_e( 'نمونه صوتی عمومی (اختیاری)', 'arabook-core' ); ?></label>
					<input type="hidden" id="_arabook_sample_audio" name="_arabook_sample_audio" value="<?php echo esc_attr( $sample_id ? $sample_id : '' ); ?>">
					<span class="arabook-sample-name"><?php echo $sample_id ? esc_html( wp_basename( (string) get_attached_file( $sample_id ) ) ) : esc_html__( 'فایلی انتخاب نشده', 'arabook-core' ); ?></span>
					<button type="button" class="button" id="_arabook_sample_audio_button"><?php esc_html_e( 'انتخاب از کتابخانه', 'arabook-core' ); ?></button>
					<button type="button" class="button-link arabook-sample-remove" <?php echo $sample_id ? '' : 'hidden'; ?>><?php esc_html_e( 'حذف', 'arabook-core' ); ?></button>
					<span class="description"><?php esc_html_e( 'فایل‌های کتابخانه رسانه عمومی هستند؛ فقط یک بخش کوتاه و مجاز برای پیش‌شنود بارگذاری کنید، نه فایل کامل کتاب.', 'arabook-core' ); ?></span>
				</p>
				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => '_arabook_rights_confirmed',
						'label'       => __( 'تأیید حق انتشار', 'arabook-core' ),
						'value'       => $meta( '_arabook_rights_confirmed' ) ? $meta( '_arabook_rights_confirmed' ) : 'no',
						'cbvalue'     => 'yes',
						'description' => __( 'مجوز فروش و انتشار نسخه صوتی این اثر را دارم. بدون این تأیید، محصول قابل خرید نیست و فایل دانلودی فعال نمی‌شود.', 'arabook-core' ),
					)
				);
				?>
				<p class="form-field arabook-note">
					<?php
					$delivery_labels = array(
						'disabled'     => __( 'غیرفعال (کتاب‌های صوتی قابل خرید نیستند)', 'arabook-core' ),
						'manual'       => __( 'تحویل دستی / خارج از سایت', 'arabook-core' ),
						'wc_downloads' => __( 'فایل دانلودی امن ووکامرس', 'arabook-core' ),
					);
					printf(
						/* translators: 1: شیوه تحویل 2: پیوند تنظیمات */
						esc_html__( 'شیوه تحویل فعلی: %1$s — %2$s', 'arabook-core' ),
						'<strong>' . esc_html( $delivery_labels[ $delivery ] ?? $delivery ) . '</strong>',
						'<a href="' . esc_url( admin_url( 'admin.php?page=arabook-settings' ) ) . '">' . esc_html__( 'تغییر در تنظیمات آرابوک', 'arabook-core' ) . '</a>'
					);
					?>
				</p>
			</div>

			<div class="options_group arabook-show-chaptered">
				<h4 class="arabook-group-title"><?php esc_html_e( 'فصل‌ها', 'arabook-core' ); ?></h4>
				<?php if ( 'wc_downloads' === $delivery ) : ?>
					<p class="form-field arabook-note"><?php esc_html_e( 'برای تحویل فایل: گزینه «دانلودی» را در بالای صفحه بزنید، در تب «همگانی» برای هر فصل یک فایل دانلودی بارگذاری کنید (ووکامرس آن را در پوشه محافظت‌شده نگه می‌دارد)، محصول را ذخیره کنید و سپس فایل هر فصل را از ستون «فایل» انتخاب کنید.', 'arabook-core' ); ?></p>
				<?php else : ?>
					<p class="form-field arabook-note"><?php esc_html_e( 'ساختار فصل‌ها در صفحه محصول نمایش داده می‌شود. اتصال فایل به فصل‌ها فقط وقتی فعال است که شیوه تحویل «فایل دانلودی امن ووکامرس» باشد.', 'arabook-core' ); ?></p>
				<?php endif; ?>

				<table class="widefat arabook-chapters" aria-describedby="arabook-chapters-help">
					<thead>
						<tr>
							<th scope="col" class="arabook-col-order"><span class="screen-reader-text"><?php esc_html_e( 'ترتیب', 'arabook-core' ); ?></span>#</th>
							<th scope="col"><?php esc_html_e( 'عنوان فصل', 'arabook-core' ); ?></th>
							<th scope="col" class="arabook-col-min"><?php esc_html_e( 'مدت (دقیقه)', 'arabook-core' ); ?></th>
							<?php if ( 'wc_downloads' === $delivery ) : ?>
								<th scope="col"><?php esc_html_e( 'فایل', 'arabook-core' ); ?></th>
							<?php endif; ?>
							<th scope="col" class="arabook-col-actions"><span class="screen-reader-text"><?php esc_html_e( 'عملیات', 'arabook-core' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( array_values( $chapters ) as $index => $chapter ) {
							$this->render_chapter_row( (string) $index, $chapter, $delivery, $downloads );
						}
						?>
					</tbody>
				</table>
				<script type="text/html" id="tmpl-arabook-chapter-row">
					<?php $this->render_chapter_row( '__INDEX__', array(), $delivery, $downloads ); ?>
				</script>
				<p class="arabook-chapters-actions">
					<button type="button" class="button arabook-add-chapter"><?php esc_html_e( '+ افزودن فصل', 'arabook-core' ); ?></button>
					<span id="arabook-chapters-help" class="description"><?php esc_html_e( 'ردیف‌های بدون عنوان هنگام ذخیره حذف می‌شوند.', 'arabook-core' ); ?></span>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * یک ردیف فصل.
	 *
	 * @param string $index     اندیس.
	 * @param array  $chapter   داده فصل.
	 * @param string $delivery  شیوه تحویل.
	 * @param array  $downloads فایل‌های دانلودی محصول.
	 */
	private function render_chapter_row( $index, $chapter, $delivery, $downloads ) {
		$name = 'arabook_chapters[' . $index . ']';
		?>
		<tr class="arabook-chapter-row">
			<td class="arabook-col-order"><span class="arabook-chapter-number"></span></td>
			<td>
				<label class="screen-reader-text" for="arabook-ch-title-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'عنوان فصل', 'arabook-core' ); ?></label>
				<input type="text" class="widefat" id="arabook-ch-title-<?php echo esc_attr( $index ); ?>" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $chapter['title'] ?? '' ); ?>" maxlength="200">
			</td>
			<td class="arabook-col-min">
				<label class="screen-reader-text" for="arabook-ch-min-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'مدت (دقیقه)', 'arabook-core' ); ?></label>
				<input type="number" min="0" max="2000" step="1" id="arabook-ch-min-<?php echo esc_attr( $index ); ?>" name="<?php echo esc_attr( $name ); ?>[minutes]" value="<?php echo esc_attr( ! empty( $chapter['minutes'] ) ? (string) absint( $chapter['minutes'] ) : '' ); ?>">
			</td>
			<?php if ( 'wc_downloads' === $delivery ) : ?>
				<td>
					<label class="screen-reader-text" for="arabook-ch-file-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'فایل دانلودی', 'arabook-core' ); ?></label>
					<select id="arabook-ch-file-<?php echo esc_attr( $index ); ?>" name="<?php echo esc_attr( $name ); ?>[download_id]">
						<option value=""><?php esc_html_e( '— بدون فایل —', 'arabook-core' ); ?></option>
						<?php foreach ( $downloads as $download_id => $download ) : ?>
							<option value="<?php echo esc_attr( $download_id ); ?>" <?php selected( $chapter['download_id'] ?? '', $download_id ); ?>><?php echo esc_html( $download->get_name() ? $download->get_name() : $download_id ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			<?php endif; ?>
			<td class="arabook-col-actions">
				<button type="button" class="button-link arabook-move-up" aria-label="<?php esc_attr_e( 'جابه‌جایی به بالا', 'arabook-core' ); ?>">▲</button>
				<button type="button" class="button-link arabook-move-down" aria-label="<?php esc_attr_e( 'جابه‌جایی به پایین', 'arabook-core' ); ?>">▼</button>
				<button type="button" class="button-link button-link-delete arabook-remove-chapter"><?php esc_html_e( 'حذف', 'arabook-core' ); ?></button>
			</td>
		</tr>
		<?php
	}

	/**
	 * ذخیره و اعتبارسنجی فیلدها.
	 *
	 * ووکامرس پیش از اجرای این اکشن nonce خودش (woocommerce_meta_nonce) و توانایی edit_post را بررسی کرده است؛
	 * nonce اختصاصی آرابوک لایه دفاعی دوم است.
	 *
	 * @param \WC_Product $product محصول.
	 */
	public function save( $product ) {
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_product', $product->get_id() ) ) {
			return;
		}

		$post = wp_unslash( $_POST );
		$errors = array();

		// نوع کتاب.
		$type = isset( $post['arabook_book_type'] ) ? sanitize_key( $post['arabook_book_type'] ) : '';
		if ( in_array( $type, array( 'printed', 'audio' ), true ) ) {
			wp_set_object_terms( $product->get_id(), $type, 'book_format', false );
		} else {
			$type     = arabook_get_book_type( $product->get_id() );
			$errors[] = __( 'نوع کتاب (چاپی یا صوتی) انتخاب نشده است.', 'arabook-core' );
		}

		// فیلدهای مشترک.
		$product->update_meta_data( '_arabook_publisher', $this->text( $post, '_arabook_publisher', 150 ) );
		$product->update_meta_data( '_arabook_translator', $this->text( $post, '_arabook_translator', 150 ) );

		$year = $this->int( $post, '_arabook_publish_year' );
		if ( $year && ( $year < 1300 || $year > 2100 ) ) {
			$errors[] = __( 'سال انتشار باید بین ۱۳۰۰ و ۲۱۰۰ باشد.', 'arabook-core' );
			$year     = 0;
		}
		$product->update_meta_data( '_arabook_publish_year', $year ? $year : '' );

		// کتاب چاپی.
		$isbn = $this->text( $post, '_arabook_isbn', 20 );
		$isbn = strtoupper( preg_replace( '/[^0-9Xx\-]/', '', arabook_to_latin_digits( $isbn ) ) );
		if ( '' !== $isbn && ! arabook_is_valid_isbn( $isbn ) ) {
			$errors[] = __( 'شابک واردشده معتبر نیست (رقم کنترل یا تعداد ارقام نادرست است) و ذخیره نشد.', 'arabook-core' );
			$isbn     = '';
		}
		$product->update_meta_data( '_arabook_isbn', $isbn );

		$pages = $this->int( $post, '_arabook_pages' );
		$product->update_meta_data( '_arabook_pages', ( $pages > 0 && $pages <= 20000 ) ? $pages : '' );

		$cover = $this->text( $post, '_arabook_cover_type', 20 );
		$product->update_meta_data( '_arabook_cover_type', array_key_exists( $cover, self::cover_types() ) ? $cover : '' );

		$size = $this->text( $post, '_arabook_book_size', 20 );
		$product->update_meta_data( '_arabook_book_size', array_key_exists( $size, self::book_sizes() ) ? $size : '' );

		// کتاب صوتی.
		$kind = $this->text( $post, '_arabook_audio_kind', 20 );
		$kind = array_key_exists( $kind, self::audio_kinds() ) ? $kind : '';
		$product->update_meta_data( '_arabook_audio_kind', $kind );

		$chapters = $this->sanitize_chapters( $post['arabook_chapters'] ?? array(), $product );
		$product->update_meta_data( '_arabook_chapters', $chapters );

		$duration = $this->int( $post, '_arabook_duration' );
		if ( ! $duration && 'chaptered' === $kind && $chapters ) {
			$duration = array_sum( wp_list_pluck( $chapters, 'minutes' ) );
		}
		$product->update_meta_data( '_arabook_duration', ( $duration > 0 && $duration <= 20000 ) ? $duration : '' );

		$sample = $this->int( $post, '_arabook_sample_audio' );
		if ( $sample && ( 'attachment' !== get_post_type( $sample ) || ! wp_attachment_is( 'audio', $sample ) ) ) {
			$errors[] = __( 'فایل نمونه باید یک فایل صوتی از کتابخانه رسانه باشد.', 'arabook-core' );
			$sample   = 0;
		}
		$product->update_meta_data( '_arabook_sample_audio', $sample ? $sample : '' );

		$rights = ( isset( $post['_arabook_rights_confirmed'] ) && 'yes' === $post['_arabook_rights_confirmed'] ) ? 'yes' : 'no';
		$product->update_meta_data( '_arabook_rights_confirmed', $rights );

		// خودکارسازی ویژگی‌های ووکامرس بر اساس نوع کتاب (فقط محصول ساده).
		if ( $product->is_type( 'simple' ) ) {
			if ( 'audio' === $type ) {
				$product->set_virtual( true );
			} elseif ( 'printed' === $type ) {
				$product->set_virtual( false );
				$product->set_downloadable( false );
			}
		}

		// هشدارهای کامل‌بودن اطلاعات.
		if ( 'audio' === $type ) {
			if ( ! $kind ) {
				$errors[] = __( 'نوع کتاب صوتی (نمایشی‌رادیویی یا فصل‌بندی‌شده) را مشخص کنید.', 'arabook-core' );
			}
			if ( ! $duration ) {
				$errors[] = __( 'مدت زمان کتاب صوتی وارد نشده است.', 'arabook-core' );
			}
			if ( 'chaptered' === $kind && ! $chapters ) {
				$errors[] = __( 'برای کتاب صوتی فصل‌بندی‌شده هنوز فصلی تعریف نشده است.', 'arabook-core' );
			}
		}
		if ( 'publish' === get_post_status( $product->get_id() ) || ( isset( $post['post_status'] ) && 'publish' === $post['post_status'] ) ) {
			$authors = $post['tax_input']['book_author'] ?? '';
			if ( is_array( $authors ) ) {
				$authors = implode( ',', $authors );
			}
			if ( '' === trim( (string) $authors ) && ! has_term( '', 'book_author', $product->get_id() ) ) {
				$errors[] = __( 'نویسنده کتاب وارد نشده است.', 'arabook-core' );
			}
		}

		foreach ( $errors as $error ) {
			\WC_Admin_Meta_Boxes::add_error( $error );
		}
	}

	/**
	 * پاک‌سازی فهرست فصل‌ها.
	 *
	 * @param mixed       $raw     ورودی.
	 * @param \WC_Product $product محصول.
	 * @return array<int,array{title:string,minutes:int,download_id:string}>
	 */
	private function sanitize_chapters( $raw, $product ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}
		$download_ids = array_keys( $product->get_downloads() );
		$out          = array();
		foreach ( $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$title = isset( $row['title'] ) ? mb_substr( sanitize_text_field( $row['title'] ), 0, 200 ) : '';
			if ( '' === $title ) {
				continue;
			}
			$minutes     = isset( $row['minutes'] ) ? absint( arabook_to_latin_digits( $row['minutes'] ) ) : 0;
			$download_id = isset( $row['download_id'] ) ? sanitize_text_field( $row['download_id'] ) : '';
			if ( '' !== $download_id && ! in_array( $download_id, $download_ids, true ) ) {
				$download_id = '';
			}
			$out[] = array(
				'title'       => $title,
				'minutes'     => min( $minutes, 2000 ),
				'download_id' => $download_id,
			);
			if ( count( $out ) >= self::MAX_CHAPTERS ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * خواندن متن.
	 *
	 * @param array  $post ورودی.
	 * @param string $key  کلید.
	 * @param int    $max  حداکثر طول.
	 * @return string
	 */
	private function text( $post, $key, $max ) {
		$value = isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? sanitize_text_field( (string) $post[ $key ] ) : '';
		return mb_substr( $value, 0, $max );
	}

	/**
	 * خواندن عدد صحیح (ارقام فارسی پذیرفته می‌شود).
	 *
	 * @param array  $post ورودی.
	 * @param string $key  کلید.
	 * @return int
	 */
	private function int( $post, $key ) {
		return isset( $post[ $key ] ) && is_scalar( $post[ $key ] ) ? absint( arabook_to_latin_digits( (string) $post[ $key ] ) ) : 0;
	}
}
