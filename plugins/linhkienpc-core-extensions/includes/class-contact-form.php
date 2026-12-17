<?php
/**
 * Module Form Liên hệ 2 chiều (Tích hợp wp_mail / FluentSMTP).
 *
 * Cung cấp shortcode [linhkienpc_contact_form] cho trang /lien-he/:
 * - Giao diện đồng bộ thẻ .ncu-guide-card của LINHKIENPC (responsive Mobile).
 * - Bảo vệ bằng WordPress Nonce, trường bẫy spam (honeypot) và giới hạn tần suất theo IP.
 * - Gửi Email 2 chiều qua wp_mail() (được FluentSMTP định tuyến qua SMTP chính thức):
 *   1) Gửi thông báo kèm Reply-To cho quản trị viên (linhkienpc2nd.bd@gmail.com).
 *   2) Gửi email xác nhận tự động lại cho khách hàng ngay khi tiếp nhận.
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp quản lý Form Liên hệ và xử lý gửi email AJAX 2 chiều.
 */
class LKP_Core_Contact_Form {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Contact_Form|null
	 */
	private static $instance = null;

	/**
	 * Tên action AJAX & Nonce.
	 */
	const AJAX_ACTION = 'lkp_submit_contact';
	const NONCE_NAME  = 'lkp_contact_nonce';

	/**
	 * Lấy thể hiện duy nhất của lớp.
	 *
	 * @return LKP_Core_Contact_Form
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Khởi tạo shortcode, nạp CSS và đăng ký endpoint AJAX.
	 */
	private function __construct() {
		add_shortcode( 'linhkienpc_contact_form', array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 97 );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'handle_ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_' . self::AJAX_ACTION, array( $this, 'handle_ajax_submit' ) );
	}

	/**
	 * Nạp CSS cho Form Liên hệ trên trang chứa shortcode hoặc trang /lien-he/.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		if ( is_admin() ) {
			return;
		}

		global $post;
		$has_shortcode = is_a( $post, 'WP_Post' ) && has_shortcode( (string) $post->post_content, 'linhkienpc_contact_form' );
		if ( ! $has_shortcode && ! is_page( 'lien-he' ) ) {
			return;
		}

		$css_path = LKP_CORE_DIR . 'assets/css/contact-form.css';
		$version  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : LKP_CORE_VERSION;

		wp_enqueue_style(
			'lkp-core-contact-form',
			LKP_CORE_URL . 'assets/css/contact-form.css',
			array(),
			$version
		);
	}

	/**
	 * Hiển thị giao diện Form Liên hệ qua shortcode [linhkienpc_contact_form].
	 *
	 * @return string
	 */
	public function render_shortcode() {
		$ajax_url = admin_url( 'admin-ajax.php' );
		$nonce    = wp_create_nonce( self::NONCE_NAME );
		$zalo_url = trim( (string) LKP_Core_Settings::get( 'zalo_url', 'https://zalo.me/0979212849' ) );
		$fb_url   = trim( (string) LKP_Core_Settings::get( 'facebook_url', 'https://www.facebook.com/' ) );

		ob_start();
		?>
		<section class="ncu-guide-card lkp-contact-card" id="lkp-contact-form-section" aria-labelledby="lkp-contact-form-title">
			<div class="lkp-contact-head">
				<div>
					<span class="lkp-contact-badge">Hỗ trợ trực tuyến · Email 2 chiều (FluentSMTP)</span>
					<h2 id="lkp-contact-form-title" class="ncu-guide-card-title lkp-contact-title">Gửi yêu cầu tư vấn &amp; hỗ trợ kỹ thuật</h2>
					<p class="lkp-contact-subtitle">
						Điền thông tin bên dưới để nhận báo giá Build PC, tư vấn linh kiện hoặc đặt lịch hỗ trợ. Hệ thống tự động gửi email xác nhận hai chiều ngay khi tiếp nhận.
					</p>
				</div>
				<div class="lkp-contact-quick-links">
					<?php if ( '' !== $zalo_url ) : ?>
						<a href="<?php echo esc_url( $zalo_url ); ?>" target="_blank" rel="noopener noreferrer nofollow" class="lkp-contact-chip lkp-contact-chip--zalo">
							Chat Zalo 0979212849
						</a>
					<?php endif; ?>
					<?php if ( '' !== $fb_url ) : ?>
						<a href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer nofollow" class="lkp-contact-chip lkp-contact-chip--fb">
							Fanpage Facebook
						</a>
					<?php endif; ?>
				</div>
			</div>

			<form id="lkp-contact-form" class="lkp-contact-form" method="post" novalidate>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::AJAX_ACTION ); ?>">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">
				<div class="lkp-contact-hp" aria-hidden="true">
					<label for="lkp_website">Website</label>
					<input type="text" id="lkp_website" name="lkp_website" tabindex="-1" autocomplete="off">
				</div>

				<div class="lkp-contact-grid">
					<div class="lkp-contact-field">
						<label for="lkp_name">Họ và tên <span class="lkp-req">*</span></label>
						<input type="text" id="lkp_name" name="name" required maxlength="100" placeholder="Ví dụ: Nguyễn Văn A">
					</div>

					<div class="lkp-contact-field">
						<label for="lkp_phone">Số điện thoại / Zalo <span class="lkp-req">*</span></label>
						<input type="tel" id="lkp_phone" name="phone" required maxlength="25" placeholder="Ví dụ: 0979 212 849">
					</div>

					<div class="lkp-contact-field">
						<label for="lkp_email">Email nhận phản hồi <span class="lkp-req">*</span></label>
						<input type="email" id="lkp_email" name="email" required maxlength="120" placeholder="tenban@gmail.com">
					</div>

					<div class="lkp-contact-field">
						<label for="lkp_topic">Chủ đề cần hỗ trợ</label>
						<select id="lkp_topic" name="topic">
							<option value="Tư vấn Build PC Custom">Tư vấn Build PC Custom theo ngân sách</option>
							<option value="Báo giá & Kiểm tra tồn kho linh kiện">Báo giá &amp; Kiểm tra tồn kho linh kiện</option>
							<option value="Đặt lịch vệ sinh & Bảo dưỡng Phòng Lab">Đặt lịch vệ sinh &amp; Bảo dưỡng Phòng Lab</option>
							<option value="Hỗ trợ đơn hàng & Tra cứu bảo hành">Hỗ trợ đơn hàng &amp; Tra cứu bảo hành</option>
							<option value="Yêu cầu hỗ trợ khác">Yêu cầu hỗ trợ khác</option>
						</select>
					</div>
				</div>

				<div class="lkp-contact-field lkp-contact-field--full">
					<label for="lkp_message">Nội dung chi tiết <span class="lkp-req">*</span></label>
					<textarea id="lkp_message" name="message" rows="4" required maxlength="2000" placeholder="Mô tả nhu cầu chơi game/đồ họa, tầm giá mong muốn hoặc mã đơn hàng cần hỗ trợ..."></textarea>
				</div>

				<div class="lkp-contact-actions">
					<button type="submit" id="lkp-contact-submit" class="lkp-contact-submit">
						Gửi yêu cầu liên hệ
					</button>
					<span class="lkp-contact-meta">Phản hồi qua Email &amp; Zalo trong khung giờ 08:30 – 21:00.</span>
				</div>

				<div id="lkp-contact-status" class="lkp-contact-status" role="status" aria-live="polite"></div>
			</form>
		</section>

		<script id="lkp-contact-form-js">
			(function () {
				var form = document.getElementById('lkp-contact-form');
				if (!form || form.dataset.lkpBound === '1') {
					return;
				}
				form.dataset.lkpBound = '1';

				var submitBtn = document.getElementById('lkp-contact-submit');
				var statusBox = document.getElementById('lkp-contact-status');
				var endpoint  = <?php echo wp_json_encode( $ajax_url ); ?>;

				function setStatus(type, text) {
					if (!statusBox) return;
					statusBox.className = 'lkp-contact-status is-visible is-' + type;
					statusBox.textContent = text;
				}

				form.addEventListener('submit', function (event) {
					event.preventDefault();

					if (!form.checkValidity()) {
						setStatus('error', 'Vui lòng điền đầy đủ Họ tên, Số điện thoại, Email hợp lệ và Nội dung liên hệ.');
						form.reportValidity();
						return;
					}

					var formData = new FormData(form);
					if (submitBtn) {
						submitBtn.disabled = true;
						submitBtn.textContent = 'Đang gửi yêu cầu...';
					}
					setStatus('info', 'Đang kết nối hệ thống gửi email xác nhận...');

					fetch(endpoint, {
						method: 'POST',
						credentials: 'same-origin',
						body: formData
					})
						.then(function (res) { return res.json(); })
						.then(function (json) {
							if (json && json.success) {
								setStatus('success', (json.data && json.data.message) ? json.data.message : 'Đã gửi yêu cầu liên hệ thành công!');
								form.reset();
							} else {
								setStatus('error', (json && json.data && json.data.message) ? json.data.message : 'Không thể gửi yêu cầu lúc này. Vui lòng thử lại hoặc liên hệ Zalo 0979212849.');
							}
						})
						.catch(function () {
							setStatus('error', 'Lỗi kết nối máy chủ. Quý khách vui lòng thử lại hoặc nhắn trực tiếp Zalo 0979212849.');
						})
						.finally(function () {
							if (submitBtn) {
								submitBtn.disabled = false;
								submitBtn.textContent = 'Gửi yêu cầu liên hệ';
							}
						});
				});
			})();
		</script>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Xử lý gửi yêu cầu liên hệ AJAX và phát email 2 chiều qua wp_mail() / FluentSMTP.
	 *
	 * @return void
	 */
	public function handle_ajax_submit() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_NAME ) ) {
			wp_send_json_error(
				array( 'message' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và gửi lại.' ),
				403
			);
		}

		// Kiểm tra honeypot chống bot spam.
		$honeypot = isset( $_POST['lkp_website'] ) ? trim( (string) wp_unslash( $_POST['lkp_website'] ) ) : '';
		if ( '' !== $honeypot ) {
			wp_send_json_success(
				array( 'message' => 'Cảm ơn quý khách! Yêu cầu liên hệ đã được tiếp nhận.' )
			);
		}

		// Giới hạn tần suất gửi theo IP (tối đa 5 lần / 10 phút).
		$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key = 'lkp_contact_rl_' . md5( $ip );
		$hits     = (int) get_transient( $rate_key );
		if ( $hits >= 5 ) {
			wp_send_json_error(
				array( 'message' => 'Bạn đã gửi quá nhiều yêu cầu trong thời gian ngắn. Vui lòng thử lại sau 10 phút.' ),
				429
			);
		}

		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$topic   = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : 'Yêu cầu hỗ trợ';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( '' === $name || '' === $phone || '' === $message || ! is_email( $email ) ) {
			wp_send_json_error(
				array( 'message' => 'Vui lòng kiểm tra lại Họ tên, Số điện thoại, Email hợp lệ và Nội dung tin nhắn.' ),
				400
			);
		}

		set_transient( $rate_key, $hits + 1, 10 * MINUTE_IN_SECONDS );

		$admin_email = sanitize_email( (string) get_option( 'admin_email', 'linhkienpc2nd.bd@gmail.com' ) );
		if ( ! is_email( $admin_email ) ) {
			$admin_email = 'linhkienpc2nd.bd@gmail.com';
		}

		$site_name = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		$sent_time = wp_date( 'd/m/Y H:i:s' );

		// 1. Gửi email thông báo cho Quản trị viên (kèm Reply-To là email khách hàng).
		$admin_subject = sprintf( '[%s] Liên hệ mới: %s — %s', $site_name, $topic, $name );
		$admin_body    = implode(
			"\n",
			array(
				'Bạn vừa nhận được một yêu cầu liên hệ mới từ trang /lien-he/ trên ' . home_url( '/' ),
				'------------------------------------------------------------',
				'Thời gian: ' . $sent_time,
				'Họ và tên: ' . $name,
				'Số điện thoại / Zalo: ' . $phone,
				'Email khách hàng: ' . $email,
				'Chủ đề: ' . $topic,
				'------------------------------------------------------------',
				"Nội dung chi tiết:\n" . $message,
			)
		);
		$admin_headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', $name, $email ),
		);

		$admin_sent = wp_mail( $admin_email, $admin_subject, $admin_body, $admin_headers );

		// 2. Gửi email xác nhận tự động chiều về cho khách hàng (Email 2 chiều).
		$customer_subject = sprintf( '[%s] Đã tiếp nhận yêu cầu liên hệ của bạn (%s)', $site_name, $topic );
		$customer_body    = implode(
			"\n",
			array(
				'Xin chào ' . $name . ',',
				'',
				'LINHKIENPC (NEXUS PC & LAB) đã tiếp nhận yêu cầu liên hệ của bạn với thông tin sau:',
				'- Chủ đề: ' . $topic,
				'- Số điện thoại / Zalo: ' . $phone,
				'- Thời gian tiếp nhận: ' . $sent_time,
				'- Nội dung: ' . $message,
				'',
				'Đội ngũ kỹ thuật viên sẽ phản hồi cho bạn trong thời gian sớm nhất (08:30 – 21:00 hằng ngày).',
				'Cần hỗ trợ gấp vui lòng gọi Hotline/Zalo: 0979212849.',
				'',
				'Trân trọng,',
				'LINHKIENPC — https://linhkienpc.id.vn',
			)
		);
		$customer_headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			sprintf( 'Reply-To: %s <%s>', $site_name, $admin_email ),
		);

		wp_mail( $email, $customer_subject, $customer_body, $customer_headers );

		if ( $admin_sent ) {
			wp_send_json_success(
				array( 'message' => 'Đã gửi yêu cầu thành công! Email xác nhận đã được gửi tới ' . $email . '.' )
			);
		}

		wp_send_json_error(
			array( 'message' => 'Hệ thống email đang bận. Quý khách vui lòng nhắn trực tiếp Zalo 0979212849 để được hỗ trợ ngay.' ),
			500
		);
	}
}
