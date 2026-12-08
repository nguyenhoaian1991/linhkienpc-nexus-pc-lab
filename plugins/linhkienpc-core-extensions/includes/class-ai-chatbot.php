<?php
/**
 * Module Chatbot AI Tư vấn Cấu hình PC sử dụng Google Gemini API.
 *
 * Tính năng chính:
 * - Giao diện khung chat nổi hiện đại tông xanh công nghệ LINHKIENPC ở góc dưới bên phải
 *   (căn vị trí không đè nút Back-to-Top, không đè cụm Zalo/Facebook bên trái, gọn đẹp trên Mobile 390px).
 * - REST API endpoint: POST /wp-json/linhkienpc/v1/chat
 *   + Kiểm tra X-WP-Nonce hợp lệ.
 *   + Lọc sạch dữ liệu đầu vào bằng sanitize_text_field.
 *   + Giới hạn tốc độ 15 câu hỏi / phút theo địa chỉ IP bằng WordPress Transient.
 * - Tự động tổng hợp danh sách PC bộ & linh kiện nổi bật cùng giá bán thực tế + link sản phẩm
 *   từ WooCommerce (lưu cache transient 15 phút để phản hồi nhanh).
 * - Gọi Google Gemini API qua wp_remote_post(); nếu chưa cấu hình API Key sẽ trả về thông báo
 *   hướng dẫn thân thiện (HTTP 200, tuyệt đối không gây lỗi 500 hay vỡ JS).
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp điều phối Chatbot AI (Frontend Widget + REST API + Gemini Integration + WooCommerce Cache).
 */
class LKP_Core_AI_Chatbot {

	/**
	 * Namespace và route cho REST API.
	 */
	const REST_NAMESPACE     = 'linhkienpc/v1';
	const REST_ROUTE         = '/chat';
	const REST_SESSION_ROUTE = '/session';

	/**
	 * Khóa transient cache danh mục sản phẩm WooCommerce (15 phút = 900 giây).
	 */
	const CATALOG_TRANSIENT_KEY = 'lkp_ai_wc_catalog_v2';
	const CATALOG_TTL           = 900;

	/**
	 * Giới hạn tốc độ hỏi đáp: 15 câu hỏi / 60 giây cho mỗi địa chỉ IP.
	 */
	const RATE_LIMIT_MAX    = 15;
	const RATE_LIMIT_WINDOW = 60;

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_AI_Chatbot|null
	 */
	private static $instance = null;

	/**
	 * Lấy thể hiện duy nhất của lớp AI Chatbot.
	 *
	 * @return LKP_Core_AI_Chatbot
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hàm khởi tạo: đăng ký REST API, nạp tài nguyên Frontend, vẽ widget và tự xóa cache khi cập nhật sản phẩm.
	 */
	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 96 );
		add_action( 'wp_footer', array( $this, 'render_widget' ), 95 );

		// Tự động làm mới cache sản phẩm khi kho hàng WooCommerce có thay đổi.
		add_action( 'save_post_product', array( __CLASS__, 'clear_catalog_cache' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'clear_catalog_cache' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'clear_catalog_cache' ) );
		add_action( 'trashed_post', array( $this, 'maybe_clear_cache_on_trash' ) );
	}

	/**
	 * Xóa cache transient danh mục sản phẩm WooCommerce.
	 *
	 * @return void
	 */
	public static function clear_catalog_cache() {
		delete_transient( self::CATALOG_TRANSIENT_KEY );
		delete_transient( 'lkp_ai_wc_catalog_v1' );
	}

	/**
	 * Danh sách model dự phòng theo thứ tự ưu tiên khi model cấu hình gặp lỗi 404/503/429.
	 *
	 * @return array<int, string>
	 */
	public static function get_fallback_models() {
		return array(
			LKP_Core_Settings::DEFAULT_GEMINI_MODEL,
			'gemini-flash-lite-latest',
			'gemini-3.5-flash',
			'gemini-3.1-flash-lite',
		);
	}

	/**
	 * Xóa cache nếu bài viết vừa đưa vào thùng rác là sản phẩm WooCommerce.
	 *
	 * @param int $post_id ID bài viết.
	 * @return void
	 */
	public function maybe_clear_cache_on_trash( $post_id ) {
		if ( 'product' === get_post_type( $post_id ) ) {
			self::clear_catalog_cache();
		}
	}

	/**
	 * Kiểm tra xem có được phép hiển thị Chatbot AI trên trang hiện tại hay không.
	 *
	 * @return bool
	 */
	private function should_render_frontend() {
		if (
			is_admin()
			|| wp_doing_ajax()
			|| wp_doing_cron()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| is_feed()
			|| is_embed()
			|| is_robots()
			|| is_trackback()
			|| is_customize_preview()
		) {
			return false;
		}
		return (bool) LKP_Core_Settings::get( 'chatbot_enabled', 1 );
	}

	/**
	 * Nạp tệp CSS & JS của Chatbot AI (trì hoãn defer để không ảnh hưởng tốc độ tải trang).
	 * Chỉ truyền cấu hình công khai ra Frontend, tuyệt đối không truyền Gemini API Key.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_render_frontend() ) {
			return;
		}

		$css_path = LKP_CORE_DIR . 'assets/css/ai-chatbot.css';
		$js_path  = LKP_CORE_DIR . 'assets/js/ai-chatbot.js';
		$css_ver  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : LKP_CORE_VERSION;
		$js_ver   = file_exists( $js_path ) ? (string) filemtime( $js_path ) : LKP_CORE_VERSION;

		wp_enqueue_style(
			'lkp-core-ai-chatbot',
			LKP_CORE_URL . 'assets/css/ai-chatbot.css',
			array(),
			$css_ver
		);

		$script_args = version_compare( get_bloginfo( 'version' ), '6.3', '>=' )
			? array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
			: true;

		wp_enqueue_script(
			'lkp-core-ai-chatbot',
			LKP_CORE_URL . 'assets/js/ai-chatbot.js',
			array(),
			$js_ver,
			$script_args
		);

		wp_localize_script(
			'lkp-core-ai-chatbot',
			'LKP_AI_CHAT_CONFIG',
			array(
				'endpoint'        => esc_url_raw( rest_url( self::REST_NAMESPACE . self::REST_ROUTE ) ),
				'sessionEndpoint' => esc_url_raw( rest_url( self::REST_NAMESPACE . self::REST_SESSION_ROUTE ) ),
				'nonce'           => wp_create_nonce( 'lkp_ai_chat' ),
				'zaloUrl'         => esc_url( (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' ) ),
				'greeting'        => 'Xin chào! Tôi là Trợ lý AI của LINHKIENPC (NEXUS PC & LAB). Bạn cần tư vấn cấu hình PC Gaming, đồ họa theo ngân sách hay hỏi giá linh kiện nào?',
				'quickPrompts'    => array(
					'Tư vấn PC Gaming 15 triệu',
					'PC chạy RTX 4070 giá bao nhiêu?',
					'Chính sách freeship & vệ sinh',
				),
			)
		);
	}

	/**
	 * Xuất khung HTML tối giản cho nút nổi & hộp thoại Chatbot AI ở góc dưới bên phải.
	 *
	 * @return void
	 */
	public function render_widget() {
		if ( ! $this->should_render_frontend() ) {
			return;
		}
		?>
		<div id="lkp-ai-chat-root" class="lkp-ai-chat-root" data-version="<?php echo esc_attr( LKP_CORE_VERSION ); ?>">
			<section
				id="lkp-ai-panel"
				class="lkp-ai-panel"
				role="dialog"
				aria-label="Trợ lý AI tư vấn cấu hình PC LINHKIENPC"
				aria-hidden="true"
			>
				<header class="lkp-ai-header">
					<div class="lkp-ai-header-info">
						<span class="lkp-ai-avatar" aria-hidden="true">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3h-1.5L12 21l-3.5-4H7a3 3 0 0 1-3-3v-4a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z"/>
								<circle cx="9.5" cy="11.5" r="1" fill="currentColor" stroke="none"/>
								<circle cx="14.5" cy="11.5" r="1" fill="currentColor" stroke="none"/>
							</svg>
						</span>
						<div class="lkp-ai-header-text">
							<strong class="lkp-ai-title">Trợ lý AI LINHKIENPC</strong>
							<span class="lkp-ai-subtitle">
								<span class="lkp-ai-online-dot" aria-hidden="true"></span>
								Tư vấn Build PC &amp; Báo giá 24/7
							</span>
						</div>
					</div>
					<div class="lkp-ai-header-actions">
						<button type="button" id="lkp-ai-reset" class="lkp-ai-icon-btn" title="Làm mới cuộc trò chuyện" aria-label="Làm mới cuộc trò chuyện">
							<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
								<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/>
								<path d="M3 3v5h5"/>
							</svg>
						</button>
						<button type="button" id="lkp-ai-close" class="lkp-ai-icon-btn" title="Đóng khung chat" aria-label="Đóng khung chat">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
								<path d="M18 6L6 18M6 6l12 12"/>
							</svg>
						</button>
					</div>
				</header>

				<div id="lkp-ai-messages" class="lkp-ai-messages" aria-live="polite"></div>

				<div id="lkp-ai-suggestions" class="lkp-ai-suggestions" aria-label="Câu hỏi gợi ý nhanh"></div>

				<form id="lkp-ai-form" class="lkp-ai-form" autocomplete="off">
					<input
						type="text"
						id="lkp-ai-input"
						class="lkp-ai-input"
						placeholder="Hỏi cấu hình PC, giá VGA, vệ sinh Lab..."
						maxlength="500"
						aria-label="Nhập câu hỏi tư vấn PC"
					/>
					<button type="submit" id="lkp-ai-send" class="lkp-ai-send" aria-label="Gửi câu hỏi">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
							<path d="M22 2L11 13"/>
							<path d="M22 2L15 22L11 13L2 9L22 2Z"/>
						</svg>
					</button>
				</form>
				<div class="lkp-ai-footnote">Tư vấn đồng bộ giá thực tế từ kho LINHKIENPC</div>
			</section>

			<button
				type="button"
				id="lkp-ai-toggle"
				class="lkp-ai-toggle"
				aria-label="Mở Trợ lý AI tư vấn cấu hình PC LINHKIENPC"
				aria-expanded="false"
				aria-controls="lkp-ai-panel"
				title="Trợ lý AI tư vấn PC"
			>
				<span class="lkp-ai-toggle-ring" aria-hidden="true"></span>
				<span class="lkp-ai-toggle-icon lkp-ai-toggle-icon--open" aria-hidden="true">
					<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<path d="M12 2a4 4 0 0 1 4 4v1h1a3 3 0 0 1 3 3v4a3 3 0 0 1-3 3h-1.5L12 21l-3.5-4H7a3 3 0 0 1-3-3v-4a3 3 0 0 1 3-3h1V6a4 4 0 0 1 4-4z"/>
						<circle cx="9.5" cy="11.5" r="1" fill="currentColor" stroke="none"/>
						<circle cx="14.5" cy="11.5" r="1" fill="currentColor" stroke="none"/>
					</svg>
				</span>
				<span class="lkp-ai-toggle-icon lkp-ai-toggle-icon--close" aria-hidden="true">
					<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
						<path d="M18 6L6 18M6 6l12 12"/>
					</svg>
				</span>
				<span class="lkp-ai-toggle-badge" aria-hidden="true">AI</span>
			</button>
		</div>
		<?php
	}

	/**
	 * Đăng ký REST API endpoints:
	 * - POST /wp-json/linhkienpc/v1/chat
	 * - POST /wp-json/linhkienpc/v1/session (cấp nonce mới không cache cho user đăng nhập nếu cần)
	 *
	 * @return void
	 */
	public function register_rest_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_ROUTE,
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_chat_request' ),
				'permission_callback' => array( $this, 'verify_rest_nonce' ),
				'args'                => array(
					'message' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'history' => array(
						'required' => false,
						'type'     => 'array',
						'default'  => array(),
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			self::REST_SESSION_ROUTE,
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_session_request' ),
				'permission_callback' => array( $this, 'verify_session_request' ),
			)
		);
	}

	/**
	 * Báo cho LiteSpeed Cache và trình duyệt tuyệt đối không cache các endpoint động của Chatbot.
	 *
	 * @param WP_REST_Response|null $response Đối tượng phản hồi REST tùy chọn.
	 * @return void
	 */
	private function apply_nocache_headers( $response = null ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'LINHKIENPC AI Chatbot dynamic endpoint' );

		if ( $response instanceof WP_REST_Response ) {
			$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0' );
			$response->header( 'Pragma', 'no-cache' );
			$response->header( 'X-LiteSpeed-Cache-Control', 'no-cache' );
		}
	}

	/**
	 * Chuẩn hóa tên miền để so sánh Same-Origin (chữ thường, bỏ tiền tố www.).
	 *
	 * @param string $host Tên miền thô.
	 * @return string
	 */
	private function normalize_host( $host ) {
		$host = strtolower( trim( (string) $host ) );
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return $host;
	}

	/**
	 * Kiểm tra yêu cầu có xuất phát cùng tên miền website (chống gọi chéo từ trang ngoài).
	 *
	 * @param WP_REST_Request $request Đối tượng request REST API.
	 * @return bool
	 */
	private function is_same_origin_request( WP_REST_Request $request ) {
		$site_host = $this->normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( '' === $site_host ) {
			return true;
		}

		$origin = trim( (string) $request->get_header( 'origin' ) );
		if ( '' !== $origin ) {
			$origin_host = $this->normalize_host( (string) wp_parse_url( $origin, PHP_URL_HOST ) );
			if ( '' === $origin_host || $origin_host !== $site_host ) {
				return false;
			}
		}

		$referer = trim( (string) $request->get_header( 'referer' ) );
		if ( '' !== $referer ) {
			$referer_host = $this->normalize_host( (string) wp_parse_url( $referer, PHP_URL_HOST ) );
			if ( '' === $referer_host || $referer_host !== $site_host ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Xác thực quyền gọi POST /wp-json/linhkienpc/v1/session.
	 *
	 * @param WP_REST_Request $request Đối tượng request REST API.
	 * @return true|WP_Error
	 */
	public function verify_session_request( WP_REST_Request $request ) {
		$this->apply_nocache_headers();

		if ( ! $this->is_same_origin_request( $request ) ) {
			return new WP_Error(
				'lkp_forbidden_origin',
				'Yêu cầu không hợp lệ từ tên miền bên ngoài.',
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Cấp mã nonce tươi (không cache) khi HTML bị LiteSpeed Cache lưu lâu.
	 *
	 * @param WP_REST_Request $request Đối tượng request REST API.
	 * @return WP_REST_Response
	 */
	public function handle_session_request( WP_REST_Request $request ) {
		$ip  = $this->get_client_ip();
		$key = 'lkp_ai_sess_rl_' . md5( $ip );
		$now = time();
		$st  = get_transient( $key );

		if ( ! is_array( $st ) || empty( $st['reset'] ) || (int) $st['reset'] <= $now ) {
			set_transient( $key, array( 'count' => 1, 'reset' => $now + 60 ), 60 );
		} elseif ( (int) ( $st['count'] ?? 0 ) >= 30 ) {
			$resp = new WP_REST_Response(
				array(
					'code'    => 'lkp_rate_limited',
					'message' => 'Bạn thao tác hơi nhanh, vui lòng đợi vài giây rồi thử lại.',
				),
				429
			);
			$this->apply_nocache_headers( $resp );
			return $resp;
		} else {
			$st['count'] = (int) ( $st['count'] ?? 0 ) + 1;
			set_transient( $key, $st, max( 1, (int) $st['reset'] - $now ) );
		}

		$response = new WP_REST_Response(
			array(
				'nonce' => wp_create_nonce( 'lkp_ai_chat' ),
			),
			200
		);
		$this->apply_nocache_headers( $response );
		return $response;
	}

	/**
	 * Xác thực yêu cầu Chatbot thân thiện với LiteSpeed Cache:
	 * - Chặn cross-origin từ tên miền lạ.
	 * - Chấp nhận nonce hợp lệ (`lkp_ai_chat` hoặc `wp_rest`).
	 * - Khách vãng lai chưa đăng nhập (kể cả khi trang HTML bị LiteSpeed Cache giữ nonce cũ)
	 *   được đi qua an toàn (bảo vệ bằng Same-Origin + Rate Limit theo IP + sanitize).
	 * - User đã đăng nhập có nonce cũ nhận mã `lkp_stale_nonce` để JS tự làm mới ngầm & gửi lại.
	 *
	 * @param WP_REST_Request $request Đối tượng request REST API.
	 * @return true|WP_Error
	 */
	public function verify_rest_nonce( WP_REST_Request $request ) {
		$this->apply_nocache_headers();

		if ( ! $this->is_same_origin_request( $request ) ) {
			return new WP_Error(
				'lkp_forbidden_origin',
				'Yêu cầu không hợp lệ. Vui lòng sử dụng khung chat trực tiếp trên website LINHKIENPC.',
				array( 'status' => 403 )
			);
		}

		$custom_nonce = trim( (string) $request->get_header( 'x_lkp_nonce' ) );
		$wp_nonce     = trim( (string) $request->get_header( 'x_wp_nonce' ) );

		if ( '' !== $custom_nonce && ( wp_verify_nonce( $custom_nonce, 'lkp_ai_chat' ) || wp_verify_nonce( $custom_nonce, 'wp_rest' ) ) ) {
			return true;
		}
		if ( '' !== $wp_nonce && ( wp_verify_nonce( $wp_nonce, 'wp_rest' ) || wp_verify_nonce( $wp_nonce, 'lkp_ai_chat' ) ) ) {
			return true;
		}

		// Khách vãng lai chưa đăng nhập: không chặn 403 khi LiteSpeed Cache lưu đệm HTML chứa nonce cũ.
		if ( ! is_user_logged_in() ) {
			return true;
		}

		// Người dùng đã đăng nhập có nonce cũ: báo Frontend tự làm mới nonce qua /session rồi gửi lại.
		return new WP_Error(
			'lkp_stale_nonce',
			'Phiên làm việc cần làm mới tự động, vui lòng thử lại.',
			array( 'status' => 403 )
		);
	}

	/**
	 * Lấy địa chỉ IP khách truy cập để áp dụng giới hạn tốc độ (Rate Limit).
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$candidates = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
		foreach ( $candidates as $header ) {
			if ( ! empty( $_SERVER[ $header ] ) ) {
				$raw   = sanitize_text_field( wp_unslash( (string) $_SERVER[ $header ] ) );
				$parts = explode( ',', $raw );
				$ip    = trim( $parts[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '0.0.0.0';
	}

	/**
	 * Kiểm tra và cập nhật bộ đếm Rate Limit (tối đa 15 câu hỏi / 60 giây theo IP bằng Transient).
	 *
	 * @return true|WP_Error
	 */
	private function check_rate_limit() {
		$ip  = $this->get_client_ip();
		$key = 'lkp_ai_rl_' . md5( $ip );
		$now = time();

		$bucket = get_transient( $key );
		if ( ! is_array( $bucket ) || empty( $bucket['reset'] ) || (int) $bucket['reset'] <= $now ) {
			$bucket = array(
				'count' => 1,
				'reset' => $now + self::RATE_LIMIT_WINDOW,
			);
			set_transient( $key, $bucket, self::RATE_LIMIT_WINDOW );
			return true;
		}

		$count = (int) ( $bucket['count'] ?? 0 );
		if ( $count >= self::RATE_LIMIT_MAX ) {
			$wait = max( 1, (int) $bucket['reset'] - $now );
			return new WP_Error(
				'lkp_rate_limited',
				sprintf(
					'Bạn đã gửi quá %d câu hỏi trong 1 phút. Vui lòng chờ khoảng %d giây rồi hỏi tiếp nhé!',
					self::RATE_LIMIT_MAX,
					$wait
				),
				array( 'status' => 429 )
			);
		}

		$bucket['count'] = $count + 1;
		$remaining_ttl   = max( 1, (int) $bucket['reset'] - $now );
		set_transient( $key, $bucket, $remaining_ttl );
		return true;
	}

	/**
	 * Tổng hợp ngữ cảnh danh mục sản phẩm thực tế từ WooCommerce (lưu cache transient 15 phút).
	 * Bao gồm các bộ PC bộ & linh kiện nổi bật kèm giá bán thực tế, tình trạng kho và URL sản phẩm.
	 *
	 * @return string
	 */
	private function get_woocommerce_catalog_context() {
		$cached = get_transient( self::CATALOG_TRANSIENT_KEY );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}

		if ( ! function_exists( 'wc_get_products' ) ) {
			return 'Hiện chưa kết nối được danh mục WooCommerce.';
		}

		$products = wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => 120,
				'orderby' => 'menu_order date',
				'order'   => 'ASC',
			)
		);

		if ( empty( $products ) ) {
			return 'Kho sản phẩm WooCommerce hiện đang cập nhật.';
		}

		$lines = array();
		foreach ( $products as $product ) {
			if ( ! is_a( $product, 'WC_Product' ) ) {
				continue;
			}

			$name    = wp_strip_all_tags( (string) $product->get_name() );
			$price   = (float) $product->get_price();
			$regular = (float) $product->get_regular_price();
			$link    = (string) get_permalink( $product->get_id() );
			$stock   = $product->is_in_stock() ? 'Còn hàng' : 'Tạm hết';

			$cats      = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
			$cat_label = ( is_array( $cats ) && ! empty( $cats ) ) ? implode( ', ', array_slice( $cats, 0, 2 ) ) : 'Linh kiện PC';

			$price_text = $price > 0 ? number_format( $price, 0, ',', '.' ) . '₫' : 'Liên hệ';
			if ( $regular > $price && $price > 0 ) {
				$price_text .= ' (giá gốc ' . number_format( $regular, 0, ',', '.' ) . '₫)';
			}

			$short = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $product->get_short_description() ) ) );
			if ( function_exists( 'mb_substr' ) ) {
				$short = mb_substr( $short, 0, 120 );
			} else {
				$short = substr( $short, 0, 120 );
			}

			$line = sprintf(
				'- [%s] %s | Giá: %s | %s | Link: %s',
				$cat_label,
				$name,
				$price_text,
				$stock,
				$link
			);
			if ( '' !== $short ) {
				$line .= ' | Mô tả ngắn: ' . $short;
			}
			$lines[] = $line;
		}

		$catalog_text = implode( "\n", $lines );
		set_transient( self::CATALOG_TRANSIENT_KEY, $catalog_text, self::CATALOG_TTL );
		return $catalog_text;
	}

	/**
	 * Xây dựng lời nhắc hệ thống (System Prompt) kèm thông tin cửa hàng & danh mục sản phẩm thật.
	 *
	 * @return string
	 */
	private function build_system_prompt() {
		$site_url = untrailingslashit( home_url( '/' ) );
		$zalo_url = (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' );
		$fb_url   = (string) LKP_Core_Settings::get( 'facebook_url', 'https://www.facebook.com/' );
		$catalog  = $this->get_woocommerce_catalog_context();

		return implode(
			"\n",
			array(
				'Bạn là Trợ lý AI tư vấn kỹ thuật và bán hàng chuyên nghiệp của LINHKIENPC / NEXUS PC & LAB (' . $site_url . ').',
				'',
				'QUY TẮC TRẢ LỜI BẮT BUỘC:',
				'1. Trả lời bằng tiếng Việt tự nhiên, lịch sự, ngắn gọn, dễ đọc (dùng gạch đầu dòng rõ ràng, in đậm tên sản phẩm/giá bằng **...**).',
				'2. CHỈ tư vấn giá bán và đường dẫn sản phẩm có trong DANH SÁCH SẢN PHẨM THỰC TẾ bên dưới. Tuyệt đối không bịa giá hoặc bịa URL không tồn tại.',
				'3. Khi nhắc tới một bộ PC hoặc linh kiện có trong kho, hãy kèm đúng giá bán VND và đường link đầy đủ để khách bấm xem ngay.',
				'4. Nếu khách hỏi tư vấn cấu hình theo ngân sách (VD: 15 triệu, 20 triệu, 30 triệu), ưu tiên giới thiệu các bộ PC bộ có sẵn gần ngân sách nhất, đồng thời gợi ý công cụ tự chọn linh kiện tại ' . $site_url . '/build-pc/.',
				'5. Không trả lời các nội dung ngoài lề không liên quan đến máy tính, linh kiện, dịch vụ phòng Lab hoặc mua sắm tại LINHKIENPC.',
				'',
				'THÔNG TIN CỬA HÀNG & CHÍNH SÁCH LINHKIENPC:',
				'- Website: ' . $site_url,
				'- Zalo tư vấn trực tiếp: ' . $zalo_url,
				'- Fanpage Facebook: ' . $fb_url,
				'- Công cụ tự Build PC kiểm tra tương thích: ' . $site_url . '/build-pc/',
				'- Dịch vụ Vệ sinh PC chuyên sâu & Phòng Lab: ' . $site_url . '/ve-sinh-lab/',
				'  + Gói Tiêu Chuẩn (Thổi bụi công nghiệp & tra keo Arctic MX-6): 180.000₫ (~30 phút)',
				'  + Gói Chuyên Sâu 9 bước (Thermal Grizzly Kryonaut, đi dây & Stress-Test): 290.000₫ (~60 phút)',
				'  + Custom Watercooling & Delid CPU: 650.000₫ (~120 phút)',
				'- Chính sách vận chuyển & Freeship: Giao hàng toàn quốc (COD hoặc Chuyển khoản VietQR 24/7), hỗ trợ miễn phí vận chuyển (Freeship) cho đơn hàng đủ điều kiện / khu vực nội thành — chi tiết tại ' . $site_url . '/chinh-sach-van-chuyen-giao-nhan/',
				'- Bảo hành & Đổi trả: Linh kiện chính hãng bảo hành theo tiêu chuẩn hãng (thường 36 tháng), tra cứu tại ' . $site_url . '/tra-cuu-bao-hanh/ và ' . $site_url . '/chinh-sach-doi-tra-hang/',
				'',
				'DANH SÁCH SẢN PHẨM THỰC TẾ TRONG KHO WOOCOMMERCE:',
				$catalog,
			)
		);
	}

	/**
	 * Gọi Gemini generateContent kèm tự động chuẩn hóa tên model và cơ chế fallback nhiều model
	 * khi model chính trả về 404/429/500/502/503/504 hoặc lỗi kết nối tạm thời.
	 *
	 * @param string               $api_key       Gemini API Key đọc từ wp_options.
	 * @param string               $primary_model Model ưu tiên do quản trị viên cấu hình.
	 * @param array<string, mixed> $payload       Nội dung JSON gửi tới Gemini API.
	 * @return array<string, mixed>
	 */
	private function call_gemini_with_fallback( $api_key, $primary_model, array $payload ) {
		$normalized_primary = LKP_Core_Settings::normalize_model_name( $primary_model );
		$candidates         = array( $normalized_primary );

		foreach ( self::get_fallback_models() as $fb_model ) {
			$clean_fb = LKP_Core_Settings::normalize_model_name( $fb_model, '' );
			if ( '' !== $clean_fb && ! in_array( $clean_fb, $candidates, true ) ) {
				$candidates[] = $clean_fb;
			}
		}

		// Giới hạn tối đa 4 model ứng viên để đảm bảo tốc độ phản hồi cho khách.
		$candidates   = array_slice( $candidates, 0, 4 );
		$last_status  = 0;
		$last_model   = $normalized_primary;
		$last_is_net  = false;
		$body_encoded = wp_json_encode( $payload );

		$attempt_idx  = 0;
		foreach ( $candidates as $candidate_model ) {
			$last_model = $candidate_model;
			$timeout    = ( 0 === $attempt_idx && count( $candidates ) > 1 ) ? 14 : 16;
			++$attempt_idx;
			$endpoint   = sprintf(
				'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent',
				rawurlencode( $candidate_model )
			);

			$response = wp_remote_post(
				$endpoint,
				array(
					'timeout' => $timeout,
					'headers' => array(
						'Content-Type'   => 'application/json; charset=utf-8',
						'x-goog-api-key' => $api_key,
					),
					'body'    => $body_encoded,
				)
			);

			if ( is_wp_error( $response ) ) {
				$last_is_net = true;
				$last_status = 0;
				continue;
			}

			$last_is_net = false;
			$status_code = (int) wp_remote_retrieve_response_code( $response );
			$body_raw    = (string) wp_remote_retrieve_body( $response );
			$data        = json_decode( $body_raw, true );
			$last_status = $status_code;

			if ( 200 === $status_code && is_array( $data ) ) {
				$reply_parts = array();
				if ( ! empty( $data['candidates'][0]['content']['parts'] ) && is_array( $data['candidates'][0]['content']['parts'] ) ) {
					foreach ( $data['candidates'][0]['content']['parts'] as $part ) {
						// Bỏ qua phần suy luận nội bộ (thought) ở các model thinking Gemini 2.5 / 3.x.
						if ( ! empty( $part['thought'] ) ) {
							continue;
						}
						if ( isset( $part['text'] ) && is_string( $part['text'] ) ) {
							$reply_parts[] = $part['text'];
						}
					}
				}

				$reply_text = trim( implode( "\n", $reply_parts ) );
				if ( '' !== $reply_text ) {
					return array(
						'ok'          => true,
						'model'       => $candidate_model,
						'status_code' => 200,
						'reply'       => $reply_text,
					);
				}
				continue;
			}

			// Nếu lỗi xác thực API Key (401/403) thì dừng ngay, không thử thêm model khác.
			if ( 401 === $status_code || 403 === $status_code ) {
				break;
			}

			// Nếu 404 (model không tồn tại), 429 (quota model), 500/502/503/504 (quá tải/tạm lỗi) -> tự động fallback sang model kế tiếp.
			if ( in_array( $status_code, array( 404, 429, 500, 502, 503, 504 ), true ) ) {
				continue;
			}

			// Các lỗi 400 khác: vẫn thử model dự phòng tiếp theo phòng trường hợp cấu hình model không tương thích.
		}

		return array(
			'ok'          => false,
			'model'       => $last_model,
			'status_code' => $last_status,
			'is_network'  => $last_is_net,
		);
	}

	/**
	 * Xử lý yêu cầu POST /wp-json/linhkienpc/v1/chat và trả phản hồi JSON cho Frontend.
	 *
	 * @param WP_REST_Request $request Đối tượng request REST API.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle_chat_request( WP_REST_Request $request ) {
		$this->apply_nocache_headers();

		if ( ! (bool) LKP_Core_Settings::get( 'chatbot_enabled', 1 ) ) {
			$resp = new WP_REST_Response(
				array(
					'ok'         => false,
					'configured' => false,
					'reply'      => 'Trợ lý AI hiện đang tạm tắt bởi quản trị viên.',
				),
				200
			);
			$this->apply_nocache_headers( $resp );
			return $resp;
		}

		// Kiểm tra giới hạn tốc độ 15 câu hỏi / phút theo IP.
		$rate_check = $this->check_rate_limit();
		if ( is_wp_error( $rate_check ) ) {
			return $rate_check;
		}

		// Lọc và kiểm tra câu hỏi đầu vào.
		$message = trim( sanitize_text_field( (string) $request->get_param( 'message' ) ) );
		if ( '' === $message ) {
			return new WP_Error(
				'lkp_empty_message',
				'Vui lòng nhập câu hỏi của bạn trước khi gửi.',
				array( 'status' => 400 )
			);
		}
		if ( function_exists( 'mb_substr' ) ) {
			$message = mb_substr( $message, 0, 500 );
		} else {
			$message = substr( $message, 0, 500 );
		}

		$api_key  = trim( (string) LKP_Core_Settings::get( 'gemini_api_key', '' ) );
		$model    = LKP_Core_Settings::normalize_model_name(
			(string) LKP_Core_Settings::get( 'gemini_model', LKP_Core_Settings::DEFAULT_GEMINI_MODEL )
		);
		$zalo_url = (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' );

		// Nếu quản trị viên chưa nhập Gemini API Key -> trả thông báo thân thiện (HTTP 200, không lỗi 500).
		if ( '' === $api_key ) {
			$guide_reply = "Xin chào! Chatbot AI LINHKIENPC đã sẵn sàng hoạt động, nhưng quản trị viên hiện chưa nhập **Gemini API Key**.\n\n"
				. "- **Quản trị viên**: Vui lòng truy cập **WP Admin → Cài đặt → LINHKIENPC Core & AI**, dán Gemini API Key (tạo miễn phí tại Google AI Studio) và bấm **Lưu cấu hình**.\n"
				. '- **Khách hàng cần tư vấn ngay**: Nhắn trực tiếp qua Zalo ' . $zalo_url . ' để kỹ thuật viên hỗ trợ cấu hình PC miễn phí!';

			$resp = new WP_REST_Response(
				array(
					'ok'         => true,
					'configured' => false,
					'reply'      => $guide_reply,
				),
				200
			);
			$this->apply_nocache_headers( $resp );
			return $resp;
		}

		// Chuẩn bị lịch sử hội thoại ngắn (tối đa 4 tin gần nhất) + câu hỏi mới nhất.
		$contents    = array();
		$raw_history = $request->get_param( 'history' );
		if ( is_array( $raw_history ) ) {
			$recent = array_slice( $raw_history, -4 );
			foreach ( $recent as $turn ) {
				if ( ! is_array( $turn ) || empty( $turn['role'] ) || empty( $turn['text'] ) ) {
					continue;
				}
				$role = 'model' === $turn['role'] ? 'model' : 'user';
				$text = trim( sanitize_text_field( (string) $turn['text'] ) );
				if ( '' !== $text ) {
					$contents[] = array(
						'role'  => $role,
						'parts' => array(
							array(
								'text' => function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 400 ) : substr( $text, 0, 400 ),
							),
						),
					);
				}
			}
		}

		$contents[] = array(
			'role'  => 'user',
			'parts' => array(
				array( 'text' => $message ),
			),
		);

		$payload = array(
			'systemInstruction' => array(
				'parts' => array(
					array( 'text' => $this->build_system_prompt() ),
				),
			),
			'contents'          => $contents,
			'generationConfig'  => array(
				'temperature'     => 0.45,
				'maxOutputTokens' => 1200,
			),
		);

		$result = $this->call_gemini_with_fallback( $api_key, $model, $payload );

		if ( empty( $result['ok'] ) ) {
			$status_code = (int) ( $result['status_code'] ?? 0 );
			if ( ! empty( $result['is_network'] ) ) {
				$friendly = 'Hiện không thể kết nối tới máy chủ Gemini AI (lỗi mạng tạm thời). Bạn vui lòng thử lại sau vài giây hoặc nhắn Zalo: ' . $zalo_url;
			} elseif ( 429 === $status_code ) {
				$friendly = 'Quota miễn phí của Gemini API vừa tạm đầy. Bạn vui lòng đợi ít giây rồi thử lại hoặc nhắn Zalo: ' . $zalo_url;
			} elseif ( 401 === $status_code || 403 === $status_code ) {
				$friendly = 'Gemini API Key chưa hợp lệ hoặc chưa được bật quyền truy cập. Quản trị viên vui lòng kiểm tra lại tại WP Admin → Cài đặt → LINHKIENPC Core & AI.';
			} elseif ( 503 === $status_code ) {
				$friendly = 'Hệ thống AI Google đang có lượng truy cập cao tạm thời (503). Bạn vui lòng thử gửi lại sau vài giây hoặc nhắn trực tiếp Zalo ' . $zalo_url . ' để được hỗ trợ ngay.';
			} else {
				$friendly = 'Hệ thống AI đang bận hoặc cấu hình Gemini API Key/Model chưa hợp lệ (mã phản hồi ' . $status_code . '). Bạn có thể nhắn trực tiếp Zalo ' . $zalo_url . ' để được hỗ trợ ngay.';
			}

			$resp = new WP_REST_Response(
				array(
					'ok'         => false,
					'configured' => true,
					'reply'      => $friendly,
				),
				200
			);
			$this->apply_nocache_headers( $resp );
			return $resp;
		}

		$resp = new WP_REST_Response(
			array(
				'ok'         => true,
				'configured' => true,
				'model'      => (string) $result['model'],
				'reply'      => (string) $result['reply'],
			),
			200
		);
		$this->apply_nocache_headers( $resp );
		return $resp;
	}
}
