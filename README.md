# LINHKIENPC (`NEXUS PC & LAB`) — Kho Mã nguồn Đồ án Website Thương mại Điện tử

> **Website vận hành thực tế:** https://linhkienpc.id.vn  
> **Lĩnh vực:** Thương mại điện tử Linh kiện PC Hi-End, Công cụ Build PC Custom 9 khe linh kiện & Dịch vụ Bảo dưỡng Phòng Lab chuyên sâu  
> **Giấy phép phát hành:** GNU General Public License v2.0 hoặc mới hơn (`GPL-2.0-or-later`) — xem tệp [`LICENSE`](./LICENSE)

---

## 1. Giới thiệu Dự án

**LINHKIENPC (`NEXUS PC & LAB`)** là dự án website thương mại điện tử hoàn chỉnh xây dựng trên nền tảng **WordPress + WooCommerce (HPOS)** kết hợp **LiteSpeed Cache**, **Rank Math SEO** và bộ **Plugin OOP tự phát triển** (`LINHKIENPC Core & AI Extensions`).

Hệ thống tập trung giải quyết trọn vẹn quy trình bán hàng & chăm sóc khách hàng thực tế của một cửa hàng linh kiện máy tính:
- **Gian hàng chuẩn TMĐT (`80` sản phẩm & gói dịch vụ):** Phân tách rõ linh kiện phần cứng, PC lắp sẵn theo nhu cầu và 9 gói dịch vụ vệ sinh/bảo dưỡng phòng Lab.
- **Hero Slider 4 Bộ PC đồng bộ giá WooCommerce:** Hiển thị bảng thông số 6 linh kiện cốt lõi kèm giá bán, giá gốc gạch ngang và liên kết sản phẩm cập nhật tự động từ kho hàng.
- **Trợ lý AI Tư vấn Cấu hình PC (Google Gemini API):** Tích hợp REST API nội bộ (`/wp-json/linhkienpc/v1/chat`), tự động đọc kho sản phẩm WooCommerce (RAG-lite cache transient 15 phút), bảo vệ chống spam (`15` câu hỏi/phút theo IP) và kiểm tra `X-WP-Nonce`.
- **Đo lường & Tương tác đa kênh:** Tích hợp Google Analytics 4 (`GA4`), cụm nút liên hệ nổi Zalo/Facebook đồng bộ Footer, tối ưu SEO kỹ thuật (`Sitemap XML`, `robots.txt`, `Schema Product`, `Google Search Console`) và bảo mật hệ thống (`Limit Login Attempts Reloaded`, `UpdraftPlus Full Backup`, `FluentSMTP`).

---

## 2. Danh sách 5 Thành viên Nhóm & Phân công Vai trò

| STT | Họ và Tên | Vai trò & Hạng mục Phụ trách Chính |
| :-: | --- | --- |
| `01` | **Nguyễn Hoài Ân** | **Trưởng nhóm Kỹ thuật & Tích hợp** — Kiến trúc hệ thống, phát triển plugin OOP `linhkienpc-core-extensions`, tích hợp Gemini AI Chatbot, GA4, SEO kỹ thuật, tối ưu hiệu năng & chuẩn hóa kho GitHub |
| `02` | **Nguyễn Ngọc Trà My** | **Tổng hợp, Điều phối & Phân công** — Lập kế hoạch tiến độ, tổng hợp tài liệu kiểm định/nghiệm thu, quản lý hồ sơ minh chứng slide & điều phối nghiệm thu giữa các thành viên |
| `03` | **Nguyễn Trần Anh Tú** | **Giao diện UI/UX & Sản phẩm** — Thiết kế trải nghiệm người dùng, bố cục danh mục & trang sản phẩm, kiểm định chất lượng hình ảnh sản phẩm & banner dịch vụ |
| `04` | **Trần Thị Như Mai** | **Giỏ hàng, Thanh toán & Hóa đơn** — Quy trình giỏ hàng Mini-Cart, trải nghiệm trang Thanh toán (Desktop/Mobile), phí vận chuyển & chuẩn hóa mẫu in Hóa đơn A4 |
| `05` | **Trần Ngọc Như Ý** | **Email 2 chiều & Quản trị hệ thống** — Cấu hình gửi/nhận email giao dịch qua FluentSMTP, chính sách bảo mật đăng nhập, sao lưu định kỳ UpdraftPlus & vận hành quản trị WordPress |

---

## 3. Kiến trúc Kỹ thuật & Cấu trúc Kho Mã nguồn

```text
linhkienpc-github-repo/
├── .gitignore                          # Chặn tuyệt đối tệp bí mật, bản sao lưu & bộ nhớ đệm
├── LICENSE                             # Giấy phép chuẩn GNU General Public License v2.0
├── README.md                           # Tài liệu tổng quan dự án & hướng dẫn triển khai
├── docs/
│   ├── GIAY-PHEP-VA-GHI-NGUON.md       # Bảng kiểm kê đầy đủ 3 Theme, 13 Plugin & 4 nhóm Nguồn ảnh (Tiêu chí 7)
│   └── NHAT-KY-DUNG-AI.md              # Nhật ký sử dụng AI có trách nhiệm với 4 tình huống thực tế (Tiêu chí 10)
└── plugins/
    └── linhkienpc-core-extensions/     # Mã nguồn OOP sạch của Plugin LINHKIENPC Core & AI Extensions v1.1.1
        ├── linhkienpc-core-extensions.php  # Tệp khởi tạo Singleton, khai báo tương thích WooCommerce HPOS
        ├── includes/
        │   ├── class-settings.php          # Trang Cài đặt WP Admin (Settings API, mã hóa/lọc sạch input)
        │   ├── class-ga4.php               # Nhúng mã đo lường Google Analytics 4 chuẩn bất đồng bộ
        │   ├── class-hero-specs.php        # Hero Slider 4 bộ PC đồng bộ giá WooCommerce & điểm nhấn Menu
        │   ├── class-floating-contact.php  # Cụm nút nổi Zalo/Facebook + đồng bộ Cột 4 Footer
        │   └── class-ai-chatbot.php        # Chatbot AI Gemini (REST API, Nonce, Rate-limit, RAG-lite WC)
        └── assets/
            ├── css/
            │   ├── hero-specs.css
            │   ├── floating-contact.css
            │   └── ai-chatbot.css
            └── js/
                └── ai-chatbot.js
```

### Yêu cầu Môi trường
- **WordPress:** `6.0+` (khuyến nghị `6.5+`)
- **PHP:** `7.4+` (khuyến nghị `8.1+`)
- **WooCommerce:** `8.0+` (hỗ trợ đầy đủ High-Performance Order Storage — HPOS)

---

## 4. Hướng dẫn Cài đặt & Cấu hình Plugin `linhkienpc-core-extensions`

1. **Sao chép / Tải lên Plugin:**
   - Cách 1 (FTP/Hosting): Sao chép nguyên thư mục `plugins/linhkienpc-core-extensions/` vào `wp-content/plugins/` trên máy chủ WordPress.
   - Cách 2 (WP Admin): Nén thư mục `plugins/linhkienpc-core-extensions/` thành tệp `.zip`, sau đó vào **WP Admin → Plugin → Cài mới → Tải plugin lên** và cài đặt.
2. **Kích hoạt Plugin:**
   - Vào **WP Admin → Plugin → Plugin đã cài đặt**, tìm **LINHKIENPC Core & AI Extensions** và bấm **Kích hoạt**.
3. **Cấu hình các khóa tích hợp an toàn qua WP Admin:**
   - Truy cập **WP Admin → Cài đặt → LINHKIENPC Core** (hoặc bấm trực tiếp liên kết **Cài đặt** ngay dưới tên plugin).
   - Nhập **GA4 Measurement ID** (dạng `G-XXXXXXXXXX`), **Google Gemini API Key**, chọn **Gemini Model** (mặc định `gemini-3.5-flash-lite`) cùng đường dẫn Zalo/Fanpage Facebook.
   - Nhấn **Lưu thay đổi**, sau đó bấm **Purge All** trên LiteSpeed Cache (nếu đang bật bộ nhớ đệm).

> **Lưu ý Bảo mật Quan trọng:** Tuyệt đối **KHÔNG ghi cứng** Gemini API Key, GA4 Measurement ID, mật khẩu quản trị hay chuỗi kết nối cơ sở dữ liệu vào mã nguồn PHP/JS hoặc đẩy lên GitHub. Toàn bộ thông số bí mật đều được nhập và lưu riêng trong bảng `wp_options` thông qua giao diện **WP Admin → Cài đặt → LINHKIENPC Core**.

---

## 5. Tóm tắt Giấy phép Mã nguồn mở & Tài liệu Liên quan

Nhóm cam kết **100% thành phần trên website sử dụng mã nguồn mở hợp lệ hoặc tự phát triển, 0% bản bẻ khóa (nulled)**:

| Hạng mục | Số lượng thực tế | Tóm tắt Nguồn gốc & Giấy phép |
| --- | :---: | --- |
| **Theme (Giao diện)** | `3` (`1` kích hoạt) | `NEXUS PC & LAB v1.1.4` (tự phát triển, `GPLv2+`) cùng `PC Gaming` và `Twenty Twenty-Five` (WordPress.org, `GPLv2+`). |
| **Plugin Cộng đồng** | `8` (`8` kích hoạt) | `WooCommerce`, `Rank Math SEO`, `LiteSpeed Cache`, `UpdraftPlus` (`GPLv3+`); `FluentSMTP`, `Limit Login Attempts Reloaded`, `WPCode Lite`, `WordPress MCP` (`GPLv2+`) — 100% tải từ WordPress.org / GitHub chính thức Automattic. |
| **Plugin Tự phát triển** | `5` (`4` kích hoạt · `1` hợp nhất) | `LINHKIENPC Core & AI Extensions`, `NEXUS Clean UI`, `NEXUS E-Commerce Hardening & UX Polish`, `NEXUS Mini-Cart Dropdown`, `NEXUS AI Chatbox` — phát hành theo `GPL-2.0-or-later`. |
| **Hình ảnh & Đồ họa** | `4` nhóm nguồn | Ảnh linh kiện chính hãng (ASUS, MSI, Gigabyte, Lian Li, Corsair, Samsung...), 9 banner dịch vụ & bộ nhận diện nhóm tự thiết kế, biểu tượng SVG nội tuyến (`GPL-2.0-or-later`) và ghi nhận minh bạch nhóm ảnh kiểm định. |

### Tài liệu Chi tiết trong Kho Mã nguồn
- **Bảng Kiểm kê Giấy phép & Ghi nguồn chi tiết (Tiêu chí 7):** [`docs/GIAY-PHEP-VA-GHI-NGUON.md`](./docs/GIAY-PHEP-VA-GHI-NGUON.md)
- **Nhật ký Sử dụng AI Có Trách nhiệm (Tiêu chí 10):** [`docs/NHAT-KY-DUNG-AI.md`](./docs/NHAT-KY-DUNG-AI.md)
- **Toàn văn Giấy phép GNU GPL v2.0:** [`LICENSE`](./LICENSE)

- ### Phân hệ Email 2 chiều, Phân quyền & Bảo mật Hệ thống (Trần Ngọc Như Ý)
- **Email Giao dịch 2 chiều (`FluentSMTP v2.5.0`):** Kết nối bảo mật tới `smtp.gmail.com` qua cổng `587` (TLS + App Password), đạt tỷ lệ gửi thành công **14/14 email (100%, 0 lỗi)** trong ~2.97 giây cho cả Đơn hàng WooCommerce lẫn Form `/lien-he/`.
- **Phân quyền 3 cấp RBAC (5/5 Tài khoản thật):** Thiết lập đủ 5 tài khoản thành viên (3 Quản trị viên toàn quyền và 2 Quản lý cửa hàng bị chặn sửa mã nguồn/plugin lõi) cùng quy trình xử lý vòng đời đơn hàng trên **WooCommerce HPOS**.
- **Bảo mật & Sao lưu Phục hồi:** Duy trì hệ thống 0 bản cập nhật tồn đọng; kích hoạt **Limit Login Attempts Reloaded v3.4.11** (chặn sau 4 lần đăng nhập sai, khóa 20 phút, nâng lên 24 giờ nếu tái phạm) và hoàn tất bản **Full Backup 224.3 MB** bằng **UpdraftPlus v1.26.16** (đủ 5 thành phần kèm nút Restore sẵn sàng).
- ### Phân hệ Nội dung Blog SEO, Google Index & Giấy phép (Nguyễn Ngọc Trà My)
- **21/21 Bài viết Chuẩn SEO (`/tin-tuc/`):** Xuất bản đầy đủ 21 bài viết chuyên sâu về Build PC, vệ sinh tản nhiệt và benchmark; điểm **Rank Math SEO đạt 82–86/100**, gắn sẵn dữ liệu có cấu trúc Schema `BlogPosting`.
- **Điều hướng Bài viết liên quan:** Tích hợp khối gợi ý 3 bài viết cùng chuyên mục ở cuối mỗi bài tin tức, hiển thị chuẩn responsive trên di động.
- **Xác minh Google Search Console & Google Index:** GSC đọc thành công 100% `/post-sitemap.xml` (21/21 bài) và `/sitemap_index.xml` (39 trang); kiểm chứng thực tế qua truy vấn `site:linhkienpc.id.vn`.
- **Kiểm kê Bản quyền Mã nguồn mở (`docs/GIAY-PHEP-VA-GHI-NGUON.md`):** Minh bạch 100% bản quyền với 3 Theme chuẩn `GPLv2+`, 13 Plugin chính thống/tự phát triển (**0% bản nulled/crack**) và 80/80 hình ảnh lưu cục bộ có ghi nguồn rõ ràng.
- ### Phân hệ Giỏ hàng, Mã giảm giá & Thanh toán (Trần Thị Như Mai)
- **Giỏ hàng AJAX (`NEXUS Mini-Cart`):** Tự động cập nhật số lượng và tổng tiền ngay trên Mini-Cart Popover khi bấm `+ Thêm` mà không tải lại trang.
- **Tối ưu Form Thanh toán Việt Nam:** Bố cục 2 cột `4/6` gọn gàng tại `/thanh-toan/`, lược bỏ trường mã bưu điện (Postcode) không cần thiết.
- **Hệ thống Mã ưu đãi:** Kích hoạt sẵn 2 mã giảm giá hoạt động thực tế (hạn đến 31/12/2027) gồm `LINHKIENPC10` (giảm 10% giá trị giỏ hàng) và `GIAM100K` (giảm 100.000đ cho đơn từ 2.000.000đ).
- **3 Phương thức Thanh toán & Hóa đơn A4 PDF:** Hỗ trợ đầy đủ COD, Thanh toán tại cửa hàng/Lab và Chuyển khoản 24/7 qua mã **VietQR động** (tự điền đúng số tiền và nội dung `DH{MA_DON}`), kèm tính năng xuất/in Hóa đơn bán hàng khổ A4 hai chiều.
- ### Phân hệ Giao diện UI/UX & Quản trị Sản phẩm (Nguyễn Trần Anh Tú)
- **Thiết kế Giao diện Bán lẻ Công nghệ:** Xây dựng thanh **Sticky Header 7 mục** gọn gàng một hàng (tạo điểm nhấn pill-badge cho *Build PC* và *Vệ sinh chuyên sâu*), **Mega Flyout 10 nhóm linh kiện** và **Hero Slider 4 bộ PC** hiển thị Spec Card 6 linh kiện kèm giá bán động từ WooCommerce.
- **Tối ưu Responsive Mobile (`375×844px`):** Kiểm định chiều rộng thực tế `367.2px ≤ 375px` (**0 lỗi tràn ngang**), tích hợp menu ngăn kéo di động đầy đủ 8 mục điều hướng.
- **Quản trị 80/80 Sản phẩm & 43 Danh mục:** Hoàn thiện 80 sản phẩm xuất bản (0 bản nháp) phân bổ vào 43 danh mục (20 danh mục cha, 23 danh mục con), đầy đủ mã SKU, bảo hành 36 tháng, bảng thông số 8 linh kiện và bộ lọc tìm kiếm nhanh.
