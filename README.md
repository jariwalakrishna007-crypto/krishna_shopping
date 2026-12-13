# Krishna Shopping - Modern E-Commerce Platform

A complete, modern, Amazon & Flipkart-inspired online shopping application built with **Core PHP (PDO)**, **MySQL**, **Bootstrap 5**, **JavaScript**, and **Font Awesome 6**.

---

## 🌟 Key Features

### 1. Customer Shopping Experience
- **Amazon/Flipkart UI**: High-contrast navy navigation, real-time category selector, dynamic cart and wishlist badges, responsive mobile drawer.
- **Dynamic Homepage**: Multi-banner hero carousel, category shortcuts, Deals of the Day, Trending items, Best Sellers, and promotional banners.
- **Product Catalog**: Live search, category filtering, price range slider/inputs, sorting (price low-high, high-low, rating, newest), stock badges.
- **Product Details**: Image gallery with interactive thumbnail switcher, discount badges, inventory status, specifications table, verified customer reviews, and review submission.
- **Shopping Cart**: Real-time quantity adjustments, subtotal, shipping calculation (Free above ₹499), promo coupon validation (`KRISHNA10`, `WELCOME50`).
- **Checkout Pipeline**: Saved address book selector, inline new address registration, simulated online card/UPI payments or Cash on Delivery (COD).
- **Order Tracking**: Visual 4-step progress tracker (`Pending` -> `Processing` -> `Shipped` -> `Delivered`).
- **Customer Account**: Profile management, change password, order history, printable tax invoice, order cancellation, multi-address management, and wishlist.

### 2. Admin Management Panel
- **Executive Dashboard**: KPI metrics (Total Sales, Total Orders, Pending Orders, Low Stock Alerts, Total Customers), recent orders table, low inventory alerts.
- **Products Catalog**: Full CRUD, image uploads with file format verification, featured/trending/bestseller flags, and stock management.
- **Categories Manager**: Category CRUD with Font Awesome icon classes and featured display switches.
- **Orders Lifecycle**: Status progression (`Pending` -> `Processing` -> `Shipped` -> `Delivered` -> `Cancelled`), automated stock restoration on cancellation, payment status updates.
- **Coupons & Discounts**: Create percentage or fixed-amount vouchers with min order thresholds and usage caps.
- **Reviews Moderation**: Approve, reject, or delete user reviews.
- **Sales Analytics**: Revenue, average order value, top-selling products, and category-level financial breakdowns.

---

## 🔐 Credentials for Testing

### Admin Portal
- **URL**: `http://localhost/krishna_shopping/admin/login.php`
- **Email**: `admin@krishnashopping.com`
- **Password**: `Admin@12345`
*(Note: A 1-click "Autofill Admin Credentials" button is provided on the login page for convenience)*

### Customer Portal
- **URL**: `http://localhost/krishna_shopping/login.php`
- **Email**: `krishna@example.com`
- **Password**: `Customer@12345`
*(Note: A 1-click "Fill Customer Demo Credentials" button is provided on the login page)*

### Active Coupons
- `KRISHNA10`: 10% OFF on orders over ₹999 (Max cap: ₹1,500)
- `WELCOME50`: Flat ₹50 OFF on orders over ₹499
- `FESTIVE20`: 20% OFF on orders over ₹1,999 (Max cap: ₹3,000)

---

## 🚀 Setup & Installation Guide for XAMPP

1. **Start Apache and MySQL**:
   - Open **XAMPP Control Panel** and start both **Apache** and **MySQL**.
2. **Access the Project**:
   - The project is linked to `C:\xampp\htdocs\krishna_shopping`.
   - Open your web browser and navigate to:
     ```
     http://localhost/krishna_shopping
     ```
3. **Database Configuration** (`config/database.php`):
   - Database Name: `krishna_shopping`
   - Host: `localhost`
   - User: `root`
   - Password: `""` (blank by default in XAMPP)
   - To re-import initial data if needed, run:
     ```bash
     mysql -u root < database.sql
     ```

---

## 🛡️ Security Implementation
- **PHP PDO with Prepared Statements**: 100% parameter binding prevents SQL injection across all customer and admin queries.
- **Password Security**: Passwords hashed using `password_hash($pass, PASSWORD_BCRYPT)`.
- **Session Security**: Session fixation defense with `session_regenerate_id(true)`, strict admin session checks via `require_admin()`, and separate customer sessions via `require_login()`.
- **XSS Sanitization**: User outputs sanitized with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- **File Upload Protection**: Extension and MIME validation (`jpg`, `jpeg`, `png`, `webp`, `svg`), unique filename generation (`uniqid() + hash`).
- **CSRF Protection**: Token verification on critical checkout and status operations.
