# Website Bán Laptop Bằng PHP

Website thương mại điện tử bán laptop (**LaptopStore**) xây dựng bằng **PHP thuần** và **MySQL / MariaDB** (chạy trên **XAMPP**), được tổ chức tách biệt giữa giao diện người dùng (`user/`), trang quản trị (`admin/`) và các thành phần dùng chung (`includes/`).

## Chức năng chính

### 1. Trang người dùng (`index.php` -> `user/index.php`)
- **Trang chủ (`user/modules/home/`):** Hiển thị hero banner, slide quảng cáo, sản phẩm nổi bật và tin tức mới.
- **Sản phẩm (`user/modules/product/`):** Lọc và xem danh sách laptop theo danh mục, xem chi tiết sản phẩm (`?mod=product&act=detail`).
- **Tìm kiếm (`user/modules/search/`):** Tìm kiếm sản phẩm theo từ khóa.
- **Giỏ hàng & Đặt hàng (`user/modules/cart/`):** Quản lý giỏ hàng theo tài khoản (`tbl_cart`), thêm/xóa/cập nhật số lượng (`add_cart`, `del_cart`, `view_cart`) và đặt hàng (`checkout`).
- **Tài khoản khách hàng (`user/modules/customer/`):** Đăng ký, đăng nhập, đăng xuất, quản lý hồ sơ (`profile`) và theo dõi chi tiết đơn hàng (`order_detail`).
- **Trợ lý AI tư vấn (`user/layouts/chat_widget.php` & `user/modules/ai/chat.php`):** Chatbot tư vấn cấu hình và gợi ý laptop (hỗ trợ Google Gemini API và OpenAI API thông qua `includes/ai_service.php`).
- **Tin tức, Giới thiệu & Liên hệ:** `user/modules/news/`, `user/modules/about/`, `user/modules/contact/`.

### 2. Trang quản trị (`admin/index.php` & `admin/modules/`)
- **Giao diện quản trị:** Tách layout dùng chung tại `admin/layouts/` (`header.php`, `sidebar.php`, `topbar.php`, `footer.php`) và stylesheet tại `admin/assets/style.css`.
- **Xác thực & Phân quyền (`member/`):** Đăng nhập (`login`, `xl_login`), đăng xuất (`logout`), quản lý quản trị viên (`add`, `edit`, `delete`, `toggle`), quản lý nhóm quyền theo module (`groups`) và đổi mật khẩu (`password`).
- **Dashboard (`home/`):** Tổng quan tình hình sản phẩm, đơn hàng và tin tức.
- **Quản lý nội dung & bán hàng:**
  - Sản phẩm (`product/` — thêm, sửa, xóa, tích hợp trình soạn thảo `ckeditor/`)
  - Danh mục sản phẩm (`category/`)
  - Đơn hàng (`cart/`)
  - Khách hàng (`customer/`)
  - Tin tức (`news/`), Slide (`slides/`), Giới thiệu (`about/`), Liên hệ (`contact/`).

## Cơ sở dữ liệu (`database.sql`)

Database mặc định tên là **`database`**, gồm 16 bảng:
- **Sản phẩm & danh mục:** `tbl_product`, `tbl_group_product`
- **Đơn hàng, giỏ hàng & khách hàng:** `tbl_order`, `tbl_order_detail`, `tbl_cart`, `tbl_customer`
- **Tin tức:** `tbl_news`, `tbl_group_news`
- **Quản trị & phân quyền:** `tbl_admin`, `tbl_group_admin`, `tbl_modules`, `tbl_permision`
- **Nội dung trang:** `tbl_slides`, `tbl_about`, `tbl_contact`, `tbl_contact_info`

File `includes/config.php` mặc định cấu hình kết nối MySQL/MariaDB (`localhost` / `127.0.0.1`, thử lần lượt cổng `3306` và `3307`, user `root`, mật khẩu rỗng, charset `utf8mb4`), đồng thời tích hợp `includes/db_sync.php` để tự động đồng bộ dữ liệu ra `database.sql`.

## Cấu trúc thư mục

```text
BTL.com/
├── admin/                      # Trang quản trị
│   ├── assets/style.css        # CSS trang quản trị
│   ├── layouts/                # Header, sidebar, topbar, footer
│   ├── modules/                # about, cart, category, contact, customer, home, member, news, product, slides
│   └── index.php               # Điểm vào trang quản trị
├── ckeditor/                   # Trình soạn thảo văn bản cho trang quản trị
├── images/                     # Hình ảnh sản phẩm, slide, tin tức, giao diện
├── includes/
│   ├── ai_config.php           # Cấu hình chatbot AI (Gemini / OpenAI)
│   ├── ai_config.local.php     # Cấu hình khóa API cục bộ (nếu dùng)
│   ├── ai_service.php          # Xử lý gọi API AI và tư vấn sản phẩm
│   ├── config.php              # Cấu hình kết nối MySQL/MariaDB
│   ├── db_sync.php             # Tự động đồng bộ dữ liệu ra database.sql
│   └── function.php            # Các hàm dùng chung, session, phân quyền & giỏ hàng
├── user/                       # Trang người dùng (Storefront)
│   ├── assets/style.css        # CSS trang người dùng
│   ├── layouts/                # header, sidebar, footer, chat_widget
│   ├── modules/                # about, ai, cart, contact, customer, home, news, product, search
│   └── index.php               # Router giao diện người dùng
├── database.sql                # File SQL khởi tạo cấu trúc và dữ liệu mẫu
└── index.php                   # Điểm vào gốc (chuyển tiếp vào user/index.php)
```

## Hướng dẫn cài đặt & chạy trên XAMPP

1. Copy mã nguồn dự án vào thư mục `C:\xampp\htdocs\BTL.com` (hoặc thư mục tên bạn muốn trong `htdocs/`).
2. Mở **XAMPP Control Panel**, khởi động **Apache** và **MySQL**.
3. Truy cập **phpMyAdmin** (`http://localhost/phpmyadmin`), tạo cơ sở dữ liệu tên **`database`** (collation `utf8mb4_unicode_ci`) và **Import** file `database.sql`.
4. Kiểm tra thông tin kết nối trong `includes/config.php` nếu MySQL của bạn dùng user/password khác mặc định.
5. (Tùy chọn) Cấu hình API Key cho trợ lý AI trong `includes/ai_config.php` hoặc `includes/ai_config.local.php` (hoặc đặt biến môi trường `GEMINI_API_KEY` / `OPENAI_API_KEY`).
6. Truy cập website:
   - **Trang người dùng:** `http://localhost/BTL.com/`
   - **Trang quản trị:** `http://localhost/BTL.com/admin/`
