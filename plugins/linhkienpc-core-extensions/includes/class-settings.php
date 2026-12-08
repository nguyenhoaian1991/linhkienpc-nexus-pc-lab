<?php
/**
 * Module Quản lý Cấu hình Plugin (WordPress Settings API).
 *
 * Tạo trang cài đặt tại: WP Admin -> Cài đặt -> LINHKIENPC Core & AI.
 * Lưu toàn bộ cấu hình (GA4 Measurement ID, Gemini API Key, Gemini Model,
 * trạng thái Chatbot AI, Link Zalo, Link Fanpage Facebook) trong wp_options
 * để tuyệt đối không ghi cứng (hardcode) thông tin nhạy cảm vào mã nguồn.
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp quản lý cấu hình tập trung cho LINHKIENPC Core & AI Extensions.
 */
class LKP_Core_Settings {

	/**
	 * Tên khóa lưu trữ trong bảng wp_options.
	 */
	const OPTION_NAME = 'lkp_core_settings';

	/**
	 * Nhóm cài đặt dùng cho WordPress Settings API.
	 */
	const OPTION_GROUP = 'lkp_core_settings_group';

	/**
	 * Slug trang cài đặt trong WP Admin -> Cài đặt.
	 */
	const PAGE_SLUG = 'linhkienpc-core-extensions';

	/**
	 * Model Gemini mặc định ổn định (đã kiểm chứng HTTP 200 qua /v1beta/models & generateContent).
	 */
	const DEFAULT_GEMINI_MODEL = 'gemini-3.5-flash-lite';

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Settings|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp Settings.
	 *
	 * @return LKP_Core_Settings
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: gắn menu quản trị và đăng ký các trường Settings API.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_lkp_diagnose_gemini', array( $this, 'ajax_diagnose_gemini' ) );
	}

	/**
	 * Chuẩn hóa tên model Gemini: bỏ khoảng trắng, tự gỡ tiền tố "models/" nếu có và lọc ký tự hợp lệ.
	 *
	 * @param string $raw_model Tên model thô người dùng nhập hoặc từ API.
	 * @param string $fallback  Tên model dự phòng nếu rỗng.
	 * @return string
	 */
	public static function normalize_model_name( $raw_model, $fallback = self::DEFAULT_GEMINI_MODEL ) {
		$model = trim( (string) $raw_model );
		$model = preg_replace( '#^(?:models/)+#i', '', $model );
		$model = preg_replace( '/[^a-zA-Z0-9._-]/', '', (string) $model );
		$model = trim( (string) $model, '.-' );
		return '' !== $model ? $model : $fallback;
	}

	/**
	 * Trả về giá trị cấu hình mặc định an toàn (không chứa bất kỳ khóa bí mật nào).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			'ga4_measurement_id' => '',
			'gemini_api_key'     => '',
			'gemini_model'       => self::DEFAULT_GEMINI_MODEL,
			'chatbot_enabled'    => 1,
			'zalo_url'           => 'https://zalo.me/0979212849',
			'facebook_url'       => 'https://www.facebook.com/',
		);
	}

	/**
	 * Khởi tạo option mặc định trong wp_options khi kích hoạt plugin lần đầu.
	 *
	 * @return void
	 */
	public static function seed_defaults() {
		if ( false === get_option( self::OPTION_NAME, false ) ) {
			add_option( self::OPTION_NAME, self::get_defaults(), '', false );
		}
	}

	/**
	 * Lấy toàn bộ cấu hình hiện tại (đã trộn với giá trị mặc định).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Lấy giá trị của một khóa cấu hình cụ thể.
	 *
	 * @param string $key     Tên khóa cấu hình.
	 * @param mixed  $default Giá trị dự phòng nếu chưa tồn tại.
	 * @return mixed
	 */
	public static function get( $key, $default = '' ) {
		$all = self::get_all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Trả về đường dẫn trang cấu hình trong WP Admin.
	 *
	 * @return string
	 */
	public static function get_settings_url() {
		return admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
	}

	/**
	 * Đăng ký trang con tại WP Admin -> Cài đặt -> LINHKIENPC Core & AI.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_options_page(
			'LINHKIENPC Core & AI Extensions',
			'LINHKIENPC Core & AI',
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Đăng ký setting, các phân khu (section) và từng trường nhập liệu qua Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);

		// Phân khu 1: Google Analytics 4.
		add_settings_section(
			'lkp_section_ga4',
			'1. Theo dõi lưu lượng — Google Analytics 4 (GA4)',
			array( $this, 'render_ga4_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'ga4_measurement_id',
			'GA4 Measurement ID',
			array( $this, 'render_ga4_field' ),
			self::PAGE_SLUG,
			'lkp_section_ga4',
			array( 'label_for' => 'lkp_ga4_measurement_id' )
		);

		// Phân khu 2: Chatbot AI Gemini.
		add_settings_section(
			'lkp_section_chatbot',
			'2. Chatbot AI Tư vấn Cấu hình PC (Google Gemini API)',
			array( $this, 'render_chatbot_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'chatbot_enabled',
			'Bật/Tắt Chatbot AI trên web',
			array( $this, 'render_chatbot_enabled_field' ),
			self::PAGE_SLUG,
			'lkp_section_chatbot',
			array( 'label_for' => 'lkp_chatbot_enabled' )
		);

		add_settings_field(
			'gemini_api_key',
			'Gemini API Key',
			array( $this, 'render_gemini_key_field' ),
			self::PAGE_SLUG,
			'lkp_section_chatbot',
			array( 'label_for' => 'lkp_gemini_api_key' )
		);

		add_settings_field(
			'gemini_model',
			'Gemini Model',
			array( $this, 'render_gemini_model_field' ),
			self::PAGE_SLUG,
			'lkp_section_chatbot',
			array( 'label_for' => 'lkp_gemini_model' )
		);

		// Phân khu 3: Nút liên hệ nổi Zalo & Facebook.
		add_settings_section(
			'lkp_section_contact',
			'3. Cụm nút Liên hệ Nổi (Zalo & Fanpage Facebook)',
			array( $this, 'render_contact_section_intro' ),
			self::PAGE_SLUG
		);

		add_settings_field(
			'zalo_url',
			'Link Zalo',
			array( $this, 'render_zalo_url_field' ),
			self::PAGE_SLUG,
			'lkp_section_contact',
			array( 'label_for' => 'lkp_zalo_url' )
		);

		add_settings_field(
			'facebook_url',
			'Link Fanpage Facebook',
			array( $this, 'render_facebook_url_field' ),
			self::PAGE_SLUG,
			'lkp_section_contact',
			array( 'label_for' => 'lkp_facebook_url' )
		);
	}

	/**
	 * Kiểm tra, lọc và chuẩn hóa toàn bộ dữ liệu trước khi lưu vào wp_options.
	 *
	 * @param mixed $raw_input Dữ liệu người dùng gửi lên từ biểu mẫu cài đặt.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $raw_input ) {
		$defaults  = self::get_defaults();
		$saved_raw = get_option( self::OPTION_NAME, array() );
		$existing  = wp_parse_args( is_array( $saved_raw ) ? $saved_raw : array(), $defaults );
		$input     = is_array( $raw_input ) ? $raw_input : array();
		$clean     = array();

		// 1. Kiểm tra định dạng GA4 Measurement ID (VD: G-XXXXXXXXXX).
		$ga4_id = isset( $input['ga4_measurement_id'] )
			? strtoupper( sanitize_text_field( wp_unslash( (string) $input['ga4_measurement_id'] ) ) )
			: '';
		$ga4_id = trim( $ga4_id );

		if ( '' !== $ga4_id && ! preg_match( '/^G-[A-Z0-9]+$/i', $ga4_id ) ) {
			add_settings_error(
				self::OPTION_NAME,
				'invalid_ga4_id',
				'GA4 Measurement ID không đúng định dạng (ví dụ hợp lệ: G-XXXXXXXXXX). Đã giữ nguyên giá trị trước đó.',
				'error'
			);
			$clean['ga4_measurement_id'] = (string) $existing['ga4_measurement_id'];
		} else {
			$clean['ga4_measurement_id'] = $ga4_id;
		}

		// 2. Xử lý Gemini API Key: chỉ ghi đè khi nhập khóa mới hoặc khi người dùng chọn xóa khóa.
		$clear_key = ! empty( $input['clear_gemini_api_key'] );
		$new_key   = isset( $input['gemini_api_key'] )
			? trim( sanitize_text_field( wp_unslash( (string) $input['gemini_api_key'] ) ) )
			: '';

		if ( $clear_key ) {
			$clean['gemini_api_key'] = '';
		} elseif ( '' !== $new_key ) {
			$clean['gemini_api_key'] = $new_key;
		} else {
			$clean['gemini_api_key'] = trim( (string) $existing['gemini_api_key'] );
		}

		// 3. Chuẩn hóa tên Gemini Model (trim khoảng trắng, tự gỡ tiền tố "models/", chỉ giữ ký tự hợp lệ).
		$raw_model             = isset( $input['gemini_model'] )
			? sanitize_text_field( wp_unslash( (string) $input['gemini_model'] ) )
			: '';
		$clean['gemini_model'] = self::normalize_model_name( $raw_model, $defaults['gemini_model'] );

		// 4. Trạng thái Bật/Tắt Chatbot AI.
		$clean['chatbot_enabled'] = ! empty( $input['chatbot_enabled'] ) ? 1 : 0;

		// 5. Lọc URL Zalo và Fanpage Facebook.
		$zalo_url = isset( $input['zalo_url'] )
			? esc_url_raw( trim( wp_unslash( (string) $input['zalo_url'] ) ) )
			: '';
		$clean['zalo_url'] = '' !== $zalo_url ? $zalo_url : $defaults['zalo_url'];

		$fb_url = isset( $input['facebook_url'] )
			? esc_url_raw( trim( wp_unslash( (string) $input['facebook_url'] ) ) )
			: '';
		$clean['facebook_url'] = '' !== $fb_url ? $fb_url : $defaults['facebook_url'];

		return $clean;
	}

	/**
	 * Mô tả ngắn cho phân khu GA4.
	 *
	 * @return void
	 */
	public function render_ga4_section_intro() {
		echo '<p>Nhập mã đo lường Google Analytics 4 để tự động chèn thẻ <code>gtag.js</code> vào phần <code>&lt;head&gt;</code> trên giao diện người dùng (không chạy trong trang quản trị).</p>';
	}

	/**
	 * Mô tả ngắn cho phân khu Chatbot AI.
	 *
	 * @return void
	 */
	public function render_chatbot_section_intro() {
		echo '<p>Cấu hình Trợ lý AI tư vấn cấu hình PC sử dụng Google Gemini API. Khóa API được lưu an toàn trong cơ sở dữ liệu <code>wp_options</code> và tuyệt đối không gửi ra trình duyệt khách.</p>';
	}

	/**
	 * Mô tả ngắn cho phân khu Liên hệ nổi.
	 *
	 * @return void
	 */
	public function render_contact_section_intro() {
		echo '<p>Quản lý đường dẫn cho cụm nút nổi Zalo &amp; Facebook ở góc dưới bên trái và khối kết nối nhanh tại Footer Cột 4.</p>';
	}

	/**
	 * Xuất ô nhập GA4 Measurement ID.
	 *
	 * @return void
	 */
	public function render_ga4_field() {
		$value = (string) self::get( 'ga4_measurement_id', '' );
		printf(
			'<input type="text" id="lkp_ga4_measurement_id" name="%1$s[ga4_measurement_id]" value="%2$s" class="regular-text code" placeholder="G-XXXXXXXXXX" autocomplete="off" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value )
		);
		echo '<p class="description">Định dạng chuẩn: <code>G-XXXXXXXXXX</code>. Để trống nếu tạm tắt theo dõi GA4.</p>';
	}

	/**
	 * Xuất hộp chọn Bật/Tắt Chatbot AI.
	 *
	 * @return void
	 */
	public function render_chatbot_enabled_field() {
		$enabled = (int) self::get( 'chatbot_enabled', 1 );
		printf(
			'<label for="lkp_chatbot_enabled"><input type="checkbox" id="lkp_chatbot_enabled" name="%1$s[chatbot_enabled]" value="1" %2$s /> Hiển thị khung Chatbot AI tư vấn PC ở góc dưới bên phải website</label>',
			esc_attr( self::OPTION_NAME ),
			checked( 1, $enabled, false )
		);
	}

	/**
	 * Xuất ô nhập Gemini API Key dạng mật khẩu (ẩn ký tự khi trình chiếu màn hình).
	 *
	 * @return void
	 */
	public function render_gemini_key_field() {
		$has_key = '' !== trim( (string) self::get( 'gemini_api_key', '' ) );

		printf(
			'<input type="password" id="lkp_gemini_api_key" name="%1$s[gemini_api_key]" value="" class="regular-text code" placeholder="%2$s" autocomplete="new-password" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $has_key ? '•••••••••••••••••••• (để trống để giữ khóa hiện tại)' : 'Dán Gemini API Key (AIza...) tại đây' )
		);

		if ( $has_key ) {
			echo '<p class="description" style="color:#15803d;font-weight:600;">&#10003; Đã lưu Gemini API Key trong wp_options (được che ẩn để an toàn khi demo màn hình).</p>';
			printf(
				'<p style="margin-top:6px;"><label><input type="checkbox" name="%1$s[clear_gemini_api_key]" value="1" /> Xóa Gemini API Key hiện tại</label></p>',
				esc_attr( self::OPTION_NAME )
			);
		} else {
			echo '<p class="description">Chưa nhập Gemini API Key. Lấy khóa miễn phí tại <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener noreferrer">Google AI Studio</a>. Khi chưa có khóa, Chatbot vẫn mở bình thường và hiển thị thông báo hướng dẫn thân thiện.</p>';
		}
	}

	/**
	 * Xuất ô nhập Gemini Model kèm gợi ý nhanh.
	 *
	 * @return void
	 */
	public function render_gemini_model_field() {
		$model = self::normalize_model_name( (string) self::get( 'gemini_model', self::DEFAULT_GEMINI_MODEL ) );
		printf(
			'<input type="text" id="lkp_gemini_model" name="%1$s[gemini_model]" value="%2$s" list="lkp_gemini_model_list" class="regular-text code" placeholder="%3$s" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $model ),
			esc_attr( self::DEFAULT_GEMINI_MODEL )
		);
		echo '<datalist id="lkp_gemini_model_list">';
		echo '<option value="gemini-3.5-flash-lite"></option>';
		echo '<option value="gemini-flash-lite-latest"></option>';
		echo '<option value="gemini-3.5-flash"></option>';
		echo '<option value="gemini-3.1-flash-lite"></option>';
		echo '<option value="gemini-3.8-flash"></option>';
		echo '</datalist>';
		echo '<p class="description">Mặc định: <code>' . esc_html( self::DEFAULT_GEMINI_MODEL ) . '</code>. Hệ thống tự gỡ tiền tố <code>models/</code> nếu dán từ API và tự động fallback sang model khả dụng khác nếu model chính gặp lỗi 404/503/429.</p>';
	}

	/**
	 * Xuất ô nhập đường dẫn Zalo.
	 *
	 * @return void
	 */
	public function render_zalo_url_field() {
		$value = (string) self::get( 'zalo_url', 'https://zalo.me/0979212849' );
		printf(
			'<input type="url" id="lkp_zalo_url" name="%1$s[zalo_url]" value="%2$s" class="regular-text" placeholder="https://zalo.me/0979212849" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value )
		);
		echo '<p class="description">Ví dụ: <code>https://zalo.me/0979212849</code>. Số điện thoại hiển thị trên tooltip sẽ tự đồng bộ từ đường dẫn này.</p>';
	}

	/**
	 * Xuất ô nhập đường dẫn Fanpage Facebook.
	 *
	 * @return void
	 */
	public function render_facebook_url_field() {
		$value = (string) self::get( 'facebook_url', 'https://www.facebook.com/' );
		printf(
			'<input type="url" id="lkp_facebook_url" name="%1$s[facebook_url]" value="%2$s" class="regular-text" placeholder="https://www.facebook.com/linhkienpc" />',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $value )
		);
		echo '<p class="description">Nhập đường dẫn Fanpage Facebook chính thức của LINHKIENPC / NEXUS PC &amp; LAB.</p>';
	}

	/**
	 * Hiển thị giao diện trang cấu hình hoàn chỉnh trong WP Admin.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$opts        = self::get_all();
		$ga4_active  = ! empty( $opts['ga4_measurement_id'] ) && preg_match( '/^G-[A-Z0-9]+$/i', (string) $opts['ga4_measurement_id'] );
		$bot_enabled = ! empty( $opts['chatbot_enabled'] );
		$key_saved   = '' !== trim( (string) $opts['gemini_api_key'] );
		?>
		<div class="wrap">
			<h1>LINHKIENPC Core &amp; AI Extensions <span style="font-size:13px;font-weight:500;color:#64748b;">v<?php echo esc_html( LKP_CORE_VERSION ); ?></span></h1>
			<p>Bảng điều khiển tập trung cho các tiện ích mở rộng giao diện, đo lường Google Analytics 4 và Trợ lý AI tư vấn cấu hình PC của <strong>NEXUS PC &amp; LAB</strong>.</p>

			<div style="display:flex;flex-wrap:wrap;gap:12px;margin:16px 0 20px;">
				<div style="background:#fff;border:1px solid #cbd5e1;border-left:4px solid <?php echo $ga4_active ? '#16a34a' : '#f59e0b'; ?>;border-radius:6px;padding:10px 14px;min-width:220px;">
					<div style="font-size:12px;color:#64748b;">Google Analytics 4</div>
					<div style="font-size:14px;font-weight:700;margin-top:2px;color:#0f172a;">
						<?php echo $ga4_active ? 'Đang hoạt động (' . esc_html( (string) $opts['ga4_measurement_id'] ) . ')' : 'Chưa nhập Measurement ID'; ?>
					</div>
				</div>
				<div style="background:#fff;border:1px solid #cbd5e1;border-left:4px solid <?php echo ( $bot_enabled && $key_saved ) ? '#16a34a' : '#2563eb'; ?>;border-radius:6px;padding:10px 14px;min-width:240px;">
					<div style="font-size:12px;color:#64748b;">Chatbot AI (Gemini)</div>
					<div style="font-size:14px;font-weight:700;margin-top:2px;color:#0f172a;">
						<?php
						if ( ! $bot_enabled ) {
							echo 'Đang tắt trên Frontend';
						} elseif ( $key_saved ) {
							echo 'Đang bật — Đã có API Key (' . esc_html( (string) $opts['gemini_model'] ) . ')';
						} else {
							echo 'Đang bật — Chờ nhập Gemini API Key';
						}
						?>
					</div>
				</div>
				<div style="background:#fff;border:1px solid #cbd5e1;border-left:4px solid #16a34a;border-radius:6px;padding:10px 14px;min-width:220px;">
					<div style="font-size:12px;color:#64748b;">Hero Banner &amp; Nút nổi Zalo/FB</div>
					<div style="font-size:14px;font-weight:700;margin-top:2px;color:#0f172a;">Đang chạy từ Plugin OOP</div>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button( 'Lưu cấu hình LINHKIENPC' );
				?>
			</form>

			<hr style="margin:24px 0 18px;" />
			<div style="background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:16px 18px;max-width:920px;">
				<h2 style="margin-top:0;">Chẩn đoán kết nối &amp; Danh sách Model Gemini khả dụng</h2>
				<p style="margin-top:4px;color:#475569;">Công cụ chạy phía máy chủ bằng API Key đang lưu trong <code>wp_options</code> (tuyệt đối không xuất API Key ra trình duyệt) để gọi <code>GET /v1beta/models</code> và kiểm thử trực tiếp <code>POST :generateContent</code>.</p>
				<p style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
					<button type="button" id="lkp-diagnose-gemini-btn" class="button button-secondary">Quét danh sách Model &amp; Kiểm tra kết nối</button>
					<span id="lkp-diagnose-status" style="font-weight:600;color:#334155;"></span>
				</p>
				<pre id="lkp-diagnose-output" style="display:none;background:#0f172a;color:#e2e8f0;padding:14px;border-radius:6px;overflow:auto;max-height:420px;font-size:12px;line-height:1.5;"></pre>
			</div>
			<script>
			(function () {
				var btn = document.getElementById('lkp-diagnose-gemini-btn');
				var statusEl = document.getElementById('lkp-diagnose-status');
				var outEl = document.getElementById('lkp-diagnose-output');
				var modelEl = document.getElementById('lkp_gemini_model');
				if (!btn || !statusEl || !outEl) {
					return;
				}
				btn.addEventListener('click', function () {
					btn.disabled = true;
					statusEl.style.color = '#1d4ed8';
					statusEl.textContent = 'Đang truy vấn /v1beta/models và kiểm thử generateContent...';
					outEl.style.display = 'none';
					var fd = new FormData();
					fd.append('action', 'lkp_diagnose_gemini');
					fd.append('nonce', <?php echo wp_json_encode( wp_create_nonce( 'lkp_diagnose_gemini_nonce' ) ); ?>);
					fd.append('model', modelEl ? modelEl.value.trim() : '');
					fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
						.then(function (r) { return r.json(); })
						.then(function (res) {
							if (res && res.success) {
								statusEl.style.color = '#15803d';
								statusEl.textContent = 'Hoàn tất kiểm tra (' + (res.data.generate_content_models ? res.data.generate_content_models.length : 0) + ' model hỗ trợ generateContent).';
								outEl.textContent = JSON.stringify(res.data, null, 2);
								outEl.style.display = 'block';
							} else {
								statusEl.style.color = '#b91c1c';
								statusEl.textContent = (res && res.data && res.data.message) ? res.data.message : 'Kiểm tra thất bại.';
								if (res && res.data) {
									outEl.textContent = JSON.stringify(res.data, null, 2);
									outEl.style.display = 'block';
								}
							}
						})
						.catch(function () {
							statusEl.style.color = '#b91c1c';
							statusEl.textContent = 'Không thể gọi AJAX chẩn đoán.';
						})
						.finally(function () {
							btn.disabled = false;
						});
				});
			})();
			</script>
		</div>
		<?php
	}

	/**
	 * Endpoint AJAX chỉ dành cho quản trị viên: truy vấn GET /v1beta/models và test POST generateContent
	 * trực tiếp từ máy chủ bằng API Key đang lưu trong wp_options (tuyệt đối không xuất API Key).
	 *
	 * @return void
	 */
	public function ajax_diagnose_gemini() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Bạn không có quyền thực hiện thao tác này.' ), 403 );
		}
		check_ajax_referer( 'lkp_diagnose_gemini_nonce', 'nonce' );

		$api_key = trim( (string) self::get( 'gemini_api_key', '' ) );
		if ( '' === $api_key ) {
			wp_send_json_error( array( 'message' => 'Chưa có Gemini API Key được lưu trong wp_options.' ), 400 );
		}

		$requested_model = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['model'] ) ) : '';
		$saved_model     = (string) self::get( 'gemini_model', self::DEFAULT_GEMINI_MODEL );
		$target_model    = self::normalize_model_name( '' !== $requested_model ? $requested_model : $saved_model );

		$scrub = function ( $text ) use ( $api_key ) {
			$str = (string) $text;
			if ( '' !== $api_key ) {
				$str = str_replace( $api_key, '[REDACTED]', $str );
			}
			return $str;
		};

		// Bước 1: Gọi GET https://generativelanguage.googleapis.com/v1beta/models.
		$list_url  = 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=100';
		$list_resp = wp_remote_get(
			$list_url,
			array(
				'timeout' => 15,
				'headers' => array(
					'x-goog-api-key' => $api_key,
				),
			)
		);

		$list_status     = 0;
		$list_error      = '';
		$gen_models      = array();

		if ( is_wp_error( $list_resp ) ) {
			$list_error = $scrub( $list_resp->get_error_message() );
		} else {
			$list_status = (int) wp_remote_retrieve_response_code( $list_resp );
			$list_body   = json_decode( (string) wp_remote_retrieve_body( $list_resp ), true );
			if ( 200 === $list_status && is_array( $list_body ) && ! empty( $list_body['models'] ) && is_array( $list_body['models'] ) ) {
				foreach ( $list_body['models'] as $m ) {
					if ( ! is_array( $m ) || empty( $m['name'] ) ) {
						continue;
					}
					$methods = isset( $m['supportedGenerationMethods'] ) && is_array( $m['supportedGenerationMethods'] )
						? $m['supportedGenerationMethods']
						: array();
					if ( in_array( 'generateContent', $methods, true ) ) {
						$short_name = self::normalize_model_name( (string) $m['name'], '' );
						if ( '' !== $short_name ) {
							$gen_models[] = $short_name;
						}
					}
				}
			} elseif ( is_array( $list_body ) && ! empty( $list_body['error'] ) ) {
				$list_error = $scrub( wp_json_encode( $list_body['error'] ) );
			}
		}

		// Bước 2: Chọn danh sách model để test POST :generateContent (model hiện cấu hình + các model Flash khả dụng).
		$probes = array( $target_model );
		$preferred_probe_pool = array(
			'gemini-3.5-flash-lite',
			'gemini-flash-lite-latest',
			'gemini-3.5-flash',
			'gemini-3.1-flash-lite',
			'gemini-3.8-flash',
		);

		foreach ( $preferred_probe_pool as $cand ) {
			if ( in_array( $cand, $gen_models, true ) && ! in_array( $cand, $probes, true ) ) {
				$probes[] = $cand;
			}
		}
		foreach ( $gen_models as $cand ) {
			if ( count( $probes ) >= 6 ) {
				break;
			}
			if ( false !== stripos( $cand, 'flash' ) && false === stripos( $cand, 'image' ) && false === stripos( $cand, 'tts' ) && false === stripos( $cand, 'audio' ) && ! in_array( $cand, $probes, true ) ) {
				$probes[] = $cand;
			}
		}
		$probes = array_slice( array_values( array_unique( $probes ) ), 0, 6 );

		$probe_results = array();
		foreach ( $probes as $probe_model ) {
			$url   = sprintf(
				'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
				rawurlencode( $probe_model )
			);
			$start = microtime( true );
			$resp  = wp_remote_post(
				$url,
				array(
					'timeout' => 15,
					'headers' => array(
						'Content-Type'   => 'application/json; charset=utf-8',
						'x-goog-api-key' => $api_key,
					),
					'body'    => wp_json_encode(
						array(
							'contents'         => array(
								array(
									'role'  => 'user',
									'parts' => array( array( 'text' => 'Trả lời đúng 1 từ: OK' ) ),
								),
							),
							'generationConfig' => array(
								'temperature'     => 0,
								'maxOutputTokens' => 32,
							),
						)
					),
				)
			);
			$ms = (int) round( ( microtime( true ) - $start ) * 1000 );

			if ( is_wp_error( $resp ) ) {
				$probe_results[] = array(
					'model'         => $probe_model,
					'http_status'   => 0,
					'ok'            => false,
					'latency_ms'    => $ms,
					'error_status'  => $resp->get_error_code(),
					'error_message' => $scrub( $resp->get_error_message() ),
				);
				continue;
			}

			$code = (int) wp_remote_retrieve_response_code( $resp );
			$raw  = (string) wp_remote_retrieve_body( $resp );
			$json = json_decode( $raw, true );

			if ( 200 === $code && is_array( $json ) ) {
				$reply_preview = '';
				if ( ! empty( $json['candidates'][0]['content']['parts'] ) && is_array( $json['candidates'][0]['content']['parts'] ) ) {
					foreach ( $json['candidates'][0]['content']['parts'] as $part ) {
						if ( ! empty( $part['thought'] ) ) {
							continue;
						}
						if ( isset( $part['text'] ) && is_string( $part['text'] ) ) {
							$reply_preview .= trim( $part['text'] ) . ' ';
						}
					}
				}
				$probe_results[] = array(
					'model'         => $probe_model,
					'http_status'   => $code,
					'ok'            => true,
					'latency_ms'    => $ms,
					'reply_preview' => trim( substr( $reply_preview, 0, 80 ) ),
				);
			} else {
				$probe_results[] = array(
					'model'         => $probe_model,
					'http_status'   => $code,
					'ok'            => false,
					'latency_ms'    => $ms,
					'error_status'  => is_array( $json ) && isset( $json['error']['status'] ) ? (string) $json['error']['status'] : '',
					'error_message' => $scrub(
						is_array( $json ) && isset( $json['error']['message'] )
							? (string) $json['error']['message']
							: substr( $raw, 0, 300 )
					),
				);
			}
		}

		wp_send_json_success(
			array(
				'saved_model'             => self::normalize_model_name( $saved_model ),
				'tested_target_model'     => $target_model,
				'models_api_http_status'  => $list_status,
				'models_api_error'        => $list_error,
				'generate_content_models' => $gen_models,
				'probe_results'           => $probe_results,
			)
		);
	}
}
