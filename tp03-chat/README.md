# TP 03 — CHAT (PHP 8+ & MySQL)

A modern, lightweight instant-messaging web application built with vanilla PHP 8+, PDO, MySQL, and Tailwind CSS. Features session-based nickname persistence, strict XSS/SQLi protection, chronological history limited to the 20 most recent messages, and non-disruptive automatic & manual feed refresh.

## Project Structure

```text
tp03-chat/
├── config.php          # PDO database connection, session start, CSRF & message helpers
├── database.sql        # MySQL schema for the `messages` table
├── fetch_messages.php  # Lightweight JSON endpoint for automatic & manual feed polling
├── index.php           # Main chat room UI, nickname management & HTTP POST message handler
└── README.md           # Setup & architecture documentation
```

## Setup Instructions

1. **Requirements**
   - PHP **8.0+** with the `pdo_mysql` extension enabled.
   - MySQL **5.7+** or MariaDB **10.3+**.
   - Local server environment (Apache, Nginx, Laragon, XAMPP, or PHP built-in server).

2. **Database Setup**
   Import `database.sql` into MySQL:
   ```bash
   mysql -u root -p < database.sql
   ```
   Or import `database.sql` using **phpMyAdmin**.

3. **Configure Database Credentials**
   Open `config.php` and adjust the credentials if needed:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'tp03_chat');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```

4. **Run the Application**
   From the `tp03-chat/` directory, launch PHP's built-in development server:
   ```bash
   php -S localhost:8000
   ```
   Open `http://localhost:8000` in two separate browser tabs (or incognito windows) to test real-time multi-user chatting.

## Key Features Implemented

- **Session Nickname Management (`$_SESSION`):** Users pick and trim a non-empty nickname once, persisted in `$_SESSION['chat_username']`, with a one-click **(Change)** button in the header.
- **HTTP POST Instant Messaging:** Submits trimmed, non-empty messages via `POST` with Post/Redirect/Get (PRG) and automatic server-side `CURRENT_TIMESTAMP` storage.
- **Chronological History (`LIMIT 20`):** Queries `ORDER BY id DESC LIMIT 20` via PDO prepared statements and reverses the array in PHP so the newest 20 messages render from oldest (top) to newest (bottom).
- **Non-Disruptive Auto & Manual Refresh:** Polls `fetch_messages.php` every 2.5 seconds (plus a manual **Refresh** button), updating only `#chat-feed` when new messages arrive so active typing in `#message-input` is never interrupted.
- **Security Hardening:** Full `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping (server-side & client-side), PDO native prepared statements (`ATTR_EMULATE_PREPARES => false`), and session CSRF tokens.
