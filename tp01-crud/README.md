# TP 01 — CRUD (PHP 8+ & MySQL)

A clean, secure vanilla PHP 8+ and MySQL CRUD dashboard for managing a product catalog using PDO prepared statements, server-side validation, search & sorting, XSS output escaping, and CSRF-protected POST actions.

## Project Structure

```text
tp01-crud/
├── config.php      # PDO database connection, session flash helpers, CSRF & validation logic
├── database.sql    # MySQL schema (`products` table) + sample seed records
├── delete.php      # POST-only endpoint to delete a record securely
├── edit.php        # Pre-filled edit form & UPDATE handler
├── index.php       # Dashboard: CREATE form + READ table with search & sorting
└── README.md       # Installation & setup guide
```

## Setup Instructions

1. **Requirements**
   - PHP **8.0+** with `pdo_mysql` extension enabled.
   - MySQL **5.7+** or MariaDB **10.3+**.
   - Local server environment (Apache, Nginx, Laragon, XAMPP, or PHP built-in server).

2. **Import the Database**
   Run the SQL script to create `tp01_crud`, the `products` table, and 6 sample records:
   ```bash
   mysql -u root -p < database.sql
   ```
   Or import `database.sql` via **phpMyAdmin**.

3. **Configure Credentials**
   Open `config.php` and update the database constants if your local MySQL credentials differ:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'tp01_crud');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Start the Web Server**
   From the `tp01-crud/` directory, start PHP's built-in server:
   ```bash
   php -S localhost:8000
   ```
   Open `http://localhost:8000` in your browser.

## Implemented Features & Security

- **PDO with `PDO::ERRMODE_EXCEPTION`:** Configured in `config.php` with `PDO::ATTR_EMULATE_PREPARES => false`.
- **Prepared Statements (`INSERT`, `SELECT`, `UPDATE`, `DELETE`):** Every database operation uses bound parameters, plus a strict sort-column whitelist for `ORDER BY`.
- **XSS Output Escaping:** All dynamic values rendered in HTML are escaped via `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`.
- **Session Flash Messages & PRG Pattern:** Create, Update, and Delete actions redirect cleanly with one-time `$_SESSION['flash']` banners.
- **POST-Only Deletion with Confirmation:** Delete buttons submit a CSRF-protected `POST` form to `delete.php` after JavaScript `confirm()` verification.
