# Website Bán Laptop Bằng PHP

Website thương mại điện tử bán laptop xây dựng bằng **PHP thuần** và **MySQL / MariaDB** (chạy trên **XAMPP**), gồm giao diện người dùng (Storefront) và trang quản trị (Admin Dashboard).

## Chức năng chính

### 1. Trang người dùng (`index.php` & `modules/`)
- **Trang chủ (`modules/home/`):** Hiển thị hero banner, slide quảng cáo, sản phẩm nổi bật và tin tức mới.
- **Sản phẩm (`modules/product/`):** Xem danh sách laptop theo danh mục, xem chi tiết sản phẩm (`?mod=product&act=detail`).
- **Tìm kiếm (`modules/search/`):** Tìm kiếm sản phẩm theo từ khóa.
- **Giỏ hàng & Đặt hàng (`modules/cart/`):** Thêm/xóa sản phẩm trong giỏ (`add_cart`, `del_cart`, `view_cart`) và đặt hàng (`checkout`).
- **Tài khoản khách hàng (`modules/customer/`):** Đăng ký, đăng nhập, đăng xuất, quản lý hồ sơ (`profile`) và xem chi tiết đơn hàng (`order_detail`).
- **Tin tức, Giới thiệu & Liên hệ:** `modules/news/`, `modules/about/`, `modules/contact/`.

### 2. Trang quản trị (`admin/index.php` & `admin/modules/`)
- **Xác thực quản trị viên (`member/`):** Đăng nhập (`login`, `xl_login`), đăng xuất (`logout`), quản lý thành viên và đổi mật khẩu.
- **Dashboard (`home/`):** Tổng quan sản phẩm và tin tức.
- **Quản lý nội dung & bán hàng:**
  - Sản phẩm (`product/` — thêm, sửa, xóa, xem chi tiết, tích hợp bộ soạn thảo `ckeditor/`)
  - Danh mục sản phẩm (`category/`)
  - Đơn hàng & giỏ hàng (`cart/`)
  - Khách hàng (`customer/`)
  - Tin tức (`news/`), Slide (`slides/`), Giới thiệu (`about/`), Liên hệ (`contact/`).

## Cơ sở dữ liệu (`database.sql`)

Database mặc định tên là **`database`**, gồm 12 bảng:
- `tbl_product`, `tbl_group_product`
- `tbl_order`, `tbl_order_detail`, `tbl_customer`
- `tbl_news`, `tbl_group_news`
- `tbl_user`, `tbl_group_user`
- `tbl_slides`, `tbl_about`, `tbl_contact`

File `includes/config.php` mặc định cấu hình kết nối MySQL/MariaDB (`localhost` / `127.0.0.1`, thử lần lượt cổng `3306` và `3307`, user `root`, mật khẩu rỗng, charset `utf8mb4`), đồng thời tích hợp `includes/db_sync.php`.

## Cấu trúc thư mục

```text
BTL.com/
├── admin/               # Trang quản trị & các module quản lý
│   └── modules/         # about, cart, category, contact, customer, home, member, news, product, slides...
├── ckeditor/            # Trình soạn thảo văn bản cho trang quản trị
├── images/              # Hình ảnh sản phẩm, slide, giao diện
├── includes/
│   ├── config.php       # Cấu hình kết nối MySQL/MariaDB
│   ├── db_sync.php      # Đồng bộ dữ liệu SQL
│   └── function.php     # Các hàm dùng chung & session/flash helper
├── modules/             # Các module phía người dùng (home, product, cart, customer, search, news, about, contact)
├── database.sql         # File SQL khởi tạo cấu trúc và dữ liệu mẫu
├── function.php
├── index.php            # Điểm vào trang người dùng
└── style.css
```

## Hướng dẫn cài đặt & chạy trên XAMPP

1. Copy mã nguồn dự án vào thư mục `C:\xampp\htdocs\BTL.com` (hoặc thư mục tên bạn muốn trong `htdocs/`).
2. Mở **XAMPP Control Panel**, khởi động **Apache** và **MySQL**.
3. Truy cập **phpMyAdmin** (`http://localhost/phpmyadmin`), tạo cơ sở dữ liệu tên **`database`** (collation `utf8mb4_unicode_ci`) và **Import** file `database.sql`.
4. Kiểm tra thông tin kết nối trong `includes/config.php` nếu MySQL của bạn dùng user/password khác mặc định.
5. Truy cập website:
   - **Trang người dùng:** `http://localhost/BTL.com/`
   - **Trang quản trị:** `http://localhost/BTL.com/admin/`
