# TP 02 — CAPTCHA (PHP 8+ Anti-Bot Verification)

A vanilla PHP 8+ web application implementing session-backed CAPTCHA anti-bot verification with an ambiguity-free alphanumeric challenge, SVG distortion rendering, non-disruptive AJAX refresh, single-use token invalidation, and XSS/CSRF defenses.

## Project Structure

```text
tp02-captcha/
├── captcha_helper.php   # Session start, random code generator, SVG renderer & CSRF/XSS helpers
├── index.php            # Protected contact form, strict server-side CAPTCHA check & summary view
├── refresh_captcha.php  # Endpoint that regenerates $_SESSION['captcha'] without losing form inputs
└── README.md            # Setup and testing guide
```

## Setup Instructions

1. **Requirements**
   - PHP **8.0+** (no external database or GD extension required).
   - Built-in PHP server, Apache, Nginx, Laragon, or XAMPP.

2. **Run the Application**
   From the `tp02-captcha/` directory, start PHP's built-in development server:
   ```bash
   php -S localhost:8000
   ```
   Open `http://localhost:8000` in your browser.

## Testing Checklist

1. **Challenge Generation (`$_SESSION['captcha']`):**
   - Load `http://localhost:8000`. A 6-character code (excluding ambiguous `0`, `O`, `o`, `1`, `l`, `I`) is generated using `random_int()` and rendered as an angled, noisy SVG graphic.
2. **Non-Disruptive Refresh (`refresh_captcha.php`):**
   - Fill out **Name**, **Email**, **Subject**, and **Message**, then click **Refresh** next to the CAPTCHA.
   - Verify a new SVG challenge loads via `refresh_captcha.php` while all typed form inputs remain untouched.
3. **Case-Sensitive Verification & Single-Use Invalidation:**
   - Enter the CAPTCHA code in the wrong case (e.g., lowercase instead of uppercase) and submit: verify an error banner appears, form inputs are preserved, and a **brand-new** CAPTCHA code is automatically generated.
   - Enter the exact matching 6-character code and submit: verify the confirmation summary is displayed and the old CAPTCHA token is immediately invalidated in `$_SESSION['captcha']`.
