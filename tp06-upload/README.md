# TP 06 — UPLOAD (PHP 8+ & MySQL)

A secure, production-grade vanilla PHP 8+ and MySQL file upload and management application implementing strict server-side validation, real MIME inspection, cryptographic renaming, PDO prepared statements, and XSS/CSRF defenses.

## Project Structure

```text
tp06-upload/
├── config.php          # PDO database connection, upload constants, CSRF & flash helpers
├── database.sql        # MySQL schema for the `uploaded_files` table
├── delete.php          # POST-only endpoint to delete physical files and DB rows
├── index.php           # Upload form, server-side validation pipeline & responsive gallery
├── README.md           # Setup & security documentation
└── uploads/
    ├── .gitkeep        # Keeps the uploads directory tracked in Git
    └── .htaccess       # Disables script execution inside uploads/ on Apache
```

## Setup Instructions

1. **Requirements**
   - PHP **8.0+** with `pdo_mysql` and `fileinfo` (`php_fileinfo`) extensions enabled.
   - MySQL **5.7+** or MariaDB **10.3+**.
   - Local web server (Apache, Nginx, Laragon, XAMPP, or PHP built-in server).

2. **Database Setup**
   Import `database.sql` into your MySQL server:
   ```bash
   mysql -u root -p < database.sql
   ```
   Or import `database.sql` via **phpMyAdmin**.

3. **Configure Credentials**
   Open `config.php` and update the database constants if needed:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'tp06_upload');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Run the Application**
   Start PHP's built-in development server from the project root:
   ```bash
   php -S localhost:8000
   ```
   Then visit `http://localhost:8000` in your browser.

5. **Optional `php.ini` Tuning**
   Ensure `php.ini` allows at least 5 MB uploads:
   ```ini
   file_uploads = On
   upload_max_filesize = 8M
   post_max_size = 10M
   ```

## Security Highlights

- **Explicit `$_FILES['file']['error']` Handling:** Maps `UPLOAD_ERR_INI_SIZE`, `UPLOAD_ERR_FORM_SIZE`, `UPLOAD_ERR_PARTIAL`, `UPLOAD_ERR_NO_FILE`, etc., to clear user messages.
- **5 MB Server-Side Size Limit:** Enforced independently of client-side `MAX_FILE_SIZE` hints.
- **Extension Whitelist + Real MIME Verification:** Uses `finfo(FILEINFO_MIME_TYPE)` to verify actual file magic bytes against the allowed extension map (`JPG`, `PNG`, `WEBP`, `PDF`, `DOCX`, `TXT`).
- **Cryptographic Renaming:** Uses `bin2hex(random_bytes(16))` + whitelisted extension to prevent filename collisions and path traversal.
- **XSS & SQL Injection Protection:** Escapes all user-facing filenames with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` and uses PDO prepared statements (`ATTR_EMULATE_PREPARES => false`).
- **CSRF-Protected POST Deletion:** Deletes both the physical file (`unlink()`) and database record inside a transaction.
