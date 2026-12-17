<?php
/**
 * Module Bài viết liên quan (Related Posts) cuối mỗi bài Blog.
 *
 * Hiển thị khối 3 bài viết cùng chuyên mục (ảnh đại diện + tiêu đề + ngày đăng,
 * bố cục lưới 3 cột trên Desktop và tự co 1 cột trên Mobile, không sửa theme cha).
 *
 * @package LINHKIENPC_Core_Extensions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lớp hiển thị khối Bài viết liên quan ở cuối bài viết đơn (post).
 */
class LKP_Core_Related_Posts {

	/**
	 * Thể hiện duy nhất của lớp.
	 *
	 * @var LKP_Core_Related_Posts|null
	 */
	private static $instance = null;

	/**
	 * Đánh dấu các ID bài viết đã chèn khối liên quan trong vòng đời request.
	 *
	 * @var array<int, bool>
	 */
	private $rendered_post_ids = array();

	/**
	 * Lấy thể hiện duy nhất của lớp.
	 *
	 * @return LKP_Core_Related_Posts
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Khởi tạo hook nạp CSS và chèn khối bài viết liên quan cuối nội dung.
	 */
	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ), 96 );
		add_filter( 'the_content', array( $this, 'append_related_posts' ), 30 );
	}

	/**
	 * Kiểm tra có đang ở trang chi tiết bài viết công khai hay không.
	 *
	 * @return bool
	 */
	private function is_single_blog_post() {
		if (
			is_admin()
			|| wp_doing_ajax()
			|| wp_doing_cron()
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| is_feed()
			|| is_embed()
		) {
			return false;
		}
		return is_singular( 'post' );
	}

	/**
	 * Nạp tệp CSS riêng cho khối Bài viết liên quan trên trang bài viết đơn.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		if ( ! $this->is_single_blog_post() ) {
			return;
		}

		$css_path = LKP_CORE_DIR . 'assets/css/related-posts.css';
		$version  = file_exists( $css_path ) ? (string) filemtime( $css_path ) : LKP_CORE_VERSION;

		wp_enqueue_style(
			'lkp-core-related-posts',
			LKP_CORE_URL . 'assets/css/related-posts.css',
			array(),
			$version
		);
	}

	/**
	 * Truy vấn 3 bài viết cùng chuyên mục (tự động bù bài mới nhất nếu chuyên mục chưa đủ 3 bài khác).
	 *
	 * @param int $post_id ID bài viết hiện tại.
	 * @param int $limit   Số lượng bài cần lấy.
	 * @return array<int, WP_Post>
	 */
	private function get_related_posts( $post_id, $limit = 3 ) {
		$post_id = absint( $post_id );
		$limit   = max( 1, absint( $limit ) );
		$cat_ids = wp_get_post_categories( $post_id, array( 'fields' => 'ids' ) );
		$posts   = array();
		$exclude = array( $post_id );

		if ( ! empty( $cat_ids ) && ! is_wp_error( $cat_ids ) ) {
			$primary_query = new WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $limit,
					'post__not_in'        => $exclude,
					'category__in'        => array_map( 'absint', $cat_ids ),
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'orderby'             => 'date',
					'order'               => 'DESC',
				)
			);

			if ( ! empty( $primary_query->posts ) ) {
				foreach ( $primary_query->posts as $p ) {
					$posts[]   = $p;
					$exclude[] = (int) $p->ID;
				}
			}
		}

		$remaining = $limit - count( $posts );
		if ( $remaining > 0 ) {
			$fallback_query = new WP_Query(
				array(
					'post_type'           => 'post',
					'post_status'         => 'publish',
					'posts_per_page'      => $remaining,
					'post__not_in'        => $exclude,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
					'orderby'             => 'date',
					'order'               => 'DESC',
				)
			);

			if ( ! empty( $fallback_query->posts ) ) {
				foreach ( $fallback_query->posts as $p ) {
					$posts[] = $p;
				}
			}
		}

		return array_slice( $posts, 0, $limit );
	}

	/**
	 * Chèn HTML khối Bài viết liên quan vào cuối nội dung chính của bài viết đơn.
	 *
	 * @param string $content Nội dung HTML bài viết.
	 * @return string
	 */
	public function append_related_posts( $content ) {
		if ( ! $this->is_single_blog_post() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = (int) get_the_ID();
		if ( $post_id <= 0 || isset( $this->rendered_post_ids[ $post_id ] ) ) {
			return $content;
		}

		$related_posts = $this->get_related_posts( $post_id, 3 );
		if ( empty( $related_posts ) ) {
			return $content;
		}

		$this->rendered_post_ids[ $post_id ] = true;
		$news_url                            = home_url( '/tin-tuc/' );

		ob_start();
		?>
		<aside class="lkp-related-posts" aria-labelledby="lkp-related-posts-heading">
			<div class="lkp-related-header">
				<div>
					<span class="lkp-related-eyebrow">Đọc tiếp cùng chuyên mục</span>
					<h2 id="lkp-related-posts-heading" class="lkp-related-title">Bài viết liên quan</h2>
				</div>
				<a href="<?php echo esc_url( $news_url ); ?>" class="lkp-related-more">
					Xem tất cả Tin tức →
				</a>
			</div>

			<div class="lkp-related-grid">
				<?php
				foreach ( $related_posts as $related ) :
					$rel_id    = (int) $related->ID;
					$rel_link  = get_permalink( $rel_id );
					$rel_title = get_the_title( $rel_id );
					$rel_date  = get_the_date( 'd/m/Y', $rel_id );
					$rel_cats  = get_the_category( $rel_id );
					$cat_name  = ! empty( $rel_cats ) ? $rel_cats[0]->name : 'Tin tức PC';
					$thumb     = get_the_post_thumbnail(
						$rel_id,
						'medium_large',
						array(
							'class'    => 'lkp-related-img',
							'loading'  => 'lazy',
							'decoding' => 'async',
							'alt'      => $rel_title,
						)
					);
					?>
					<article class="lkp-related-card">
						<a href="<?php echo esc_url( $rel_link ); ?>" class="lkp-related-card-link">
							<div class="lkp-related-thumb">
								<?php if ( '' !== $thumb ) : ?>
									<?php echo $thumb; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php else : ?>
									<div class="lkp-related-thumb-placeholder" aria-hidden="true">
										<span>LINHKIENPC</span>
									</div>
								<?php endif; ?>
								<span class="lkp-related-cat"><?php echo esc_html( $cat_name ); ?></span>
							</div>
							<div class="lkp-related-body">
								<span class="lkp-related-date"><?php echo esc_html( $rel_date ); ?></span>
								<h3 class="lkp-related-card-title"><?php echo esc_html( $rel_title ); ?></h3>
							</div>
						</a>
					</article>
				<?php endforeach; ?>
			</div>
		</aside>
		<?php
		$related_html = ob_get_clean();

		return $content . $related_html;
	}
}
