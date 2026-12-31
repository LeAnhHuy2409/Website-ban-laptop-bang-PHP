# LaptopStore — PHP Laptop E-Commerce Website

An e-commerce web application for selling laptops (**LaptopStore**) built with **native PHP** and **MySQL / MariaDB** (configured for **XAMPP**), cleanly separated into a customer storefront (`user/`), an administration portal (`admin/`), and shared core services (`includes/`).

## Key Features

### 1. Customer Storefront (`index.php` -> `user/index.php`)
- **Home (`user/modules/home/`):** Hero banner, promotional slider, featured laptops, and latest news articles.
- **Product Catalog (`user/modules/product/`):** Browse and filter laptops by category and view full product specifications (`?mod=product&act=detail`).
- **Search (`user/modules/search/`):** Keyword-based product search.
- **Shopping Cart & Checkout (`user/modules/cart/`):** Account-linked cart management (`tbl_cart`) supporting add, remove, quantity update (`add_cart`, `del_cart`, `view_cart`), and order placement (`checkout`).
- **Customer Accounts (`user/modules/customer/`):** Registration, login, logout, profile management (`profile`), and order detail tracking (`order_detail`).
- **AI Shopping Assistant (`user/layouts/chat_widget.php` & `user/modules/ai/chat.php`):** Interactive chatbot for laptop recommendations and spec consultation powered by Google Gemini API or OpenAI API via `includes/ai_service.php`.
- **Informational Pages:** News (`user/modules/news/`), About (`user/modules/about/`), and Contact (`user/modules/contact/`).

### 2. Admin Portal (`admin/index.php` & `admin/modules/`)
- **Shared Admin Layout:** Reusable templates under `admin/layouts/` (`header.php`, `sidebar.php`, `topbar.php`, `footer.php`) styled via `admin/assets/style.css`.
- **Authentication & Role-Based Access Control (`member/`):** Admin sign-in/sign-out (`login`, `xl_login`, `logout`), administrator CRUD (`add`, `edit`, `delete`, `toggle`), module-level permission groups (`groups`), and password updates (`password`).
- **Dashboard (`home/`):** Overview of products, orders, and news metrics.
- **Catalog & Content Management:**
  - Products (`product/` — create, edit, delete with `ckeditor/` rich-text support)
  - Product Categories (`category/`)
  - Orders (`cart/`)
  - Customers (`customer/`)
  - News (`news/`), Slides (`slides/`), About (`about/`), Contact (`contact/`).

## Database (`database.sql`)

The default database name is **`database`**, containing **16 tables**:
- **Products & Categories:** `tbl_product`, `tbl_group_product`
- **Orders, Cart & Customers:** `tbl_order`, `tbl_order_detail`, `tbl_cart`, `tbl_customer`
- **News:** `tbl_news`, `tbl_group_news`
- **Admin & Permissions:** `tbl_admin`, `tbl_group_admin`, `tbl_modules`, `tbl_permision`
- **Site Content:** `tbl_slides`, `tbl_about`, `tbl_contact`, `tbl_contact_info`

By default, `includes/config.php` connects to MySQL/MariaDB on `localhost` / `127.0.0.1` (automatically trying ports `3306` and `3307`, username `root`, empty password, charset `utf8mb4`), and registers `includes/db_sync.php` to automatically sync database changes back to `database.sql`.

## Project Structure

```text
Website-ban-laptop-bang-PHP/
├── admin/                      # Administration portal
│   ├── assets/style.css        # Admin stylesheet
│   ├── layouts/                # Header, sidebar, topbar, footer
│   ├── modules/                # about, cart, category, contact, customer, home, member, news, product, slides
│   └── index.php               # Admin entry point
├── ckeditor/                   # WYSIWYG rich-text editor for admin forms
├── images/                     # Product photos, banners, news images, UI assets
├── includes/
│   ├── ai_config.php           # AI chatbot configuration (Gemini / OpenAI)
│   ├── ai_config.local.php     # Optional local API key overrides
│   ├── ai_service.php          # AI API client and product recommendation logic
│   ├── config.php              # MySQL/MariaDB connection configuration
│   ├── db_sync.php             # Automatic database.sql synchronization
│   └── function.php            # Shared helpers, sessions, permissions, and cart utilities
├── user/                       # Customer storefront
│   ├── assets/style.css        # Storefront stylesheet
│   ├── layouts/                # header, sidebar, footer, chat_widget
│   ├── modules/                # about, ai, cart, contact, customer, home, news, product, search
│   └── index.php               # Storefront router
├── database.sql                # Schema and seed data
└── index.php                   # Root entry point (forwards to user/index.php)
```

## Installation & Running on XAMPP

1. Copy the project folder into `C:\xampp\htdocs\Website-ban-laptop-bang-PHP` (or your preferred folder name inside `htdocs/`).
2. Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), create a database named **`database`** (`utf8mb4_unicode_ci` collation), and **Import** `database.sql`.
4. Update connection settings in `includes/config.php` if your MySQL server uses custom credentials.
5. *(Optional)* Configure an API key for the AI assistant in `includes/ai_config.php` / `includes/ai_config.local.php` (or set the `GEMINI_API_KEY` / `OPENAI_API_KEY` environment variables).
6. Open the application in your browser:
   - **Storefront:** `http://localhost/Website-ban-laptop-bang-PHP/`
   - **Admin Portal:** `http://localhost/Website-ban-laptop-bang-PHP/admin/`
