# Consequences — Parent/Carer-Kid Consequences App

This is a minimal PHP + MySQL web app scaffold for Dreamhost Shared Hosting.

Goals:
- Primary Carer view: manage kids and carers, send invites (email/QR)
- Carer view: manage actions (description, positive/negative consequences), star system, chat/photos
- Kid view: token/QR-based login, persistent 12-month cookie, animated UI and thumbs up/down
- Background cron job to auto-pass/fail actions with end dates

This repo contains a working skeleton. Edit `config.php` to point to your database and domain, run the SQL in `migrations.sql`, upload to Dreamhost (public_html or a subdirectory), and set the cron job as described.


Authentication:
- The API now uses PHP sessions for carer authentication. Endpoints that create or modify data as a carer require you to be logged in (session).
- New endpoints:
	- POST `/api/auth/register` {name,email,password}
	- POST `/api/auth/login` {email,password}
	- POST `/api/auth/logout`
	- GET `/api/auth/whoami`
	- POST `/api/auth/request_reset` {email} (returns reset URL for testing)
	- POST `/api/auth/reset` {token,password}

Protected endpoints (require login):
- POST `/api/actions` — creates an action and sets the current carer as owner
- POST `/api/stars` — adds stars, stored with the current carer
- POST `/api/chats` — posts a chat message as the current carer

Client-side code (`admin.php`, `carer.php`) contains simple login forms that post to the auth endpoints. For production, add CSRF protection and rate-limiting.

Deployment quick steps (Dreamhost):
1. Create a MySQL database in Dreamhost panel. Note DB name, user, password, host.
2. Edit `config.php` with database credentials and site base URL.
3. Run the SQL in `migrations.sql` (via phpMyAdmin or mysql client).
4. Upload files to your site (e.g., `~/domains/yourdomain.com/public_html/consequences/`).
5. Ensure `uploads/` is writable by PHP (chmod 775/755 as needed).
6. Set a cron job in Dreamhost panel to run `php /path/to/cron.php` daily for auto pass/fail.

Security & next steps:
- This scaffold is intentionally minimal. Before going to production you should:
	- Add proper authentication for carers (passwords, sessions) and sanitize inputs.
	- Use prepared statements (already used in API) and validate all inputs.
	- Limit uploaded file types and sizes and resize images server-side.
	- Use HTTPS (Dreamhost provides LetsEncrypt) and set secure cookies.
	- Implement email sending for invites via PHPMailer (SMTP) or Dreamhost mail.

Cookie, CORS and Upload configuration
-------------------------------------
The example config (`config.example.php`) now contains additional options:

- `smtp` — SMTP settings for PHPMailer (host, port, user, pass, secure, from_email/name).
- `debug.return_reset_token` — set to true only in local testing to return reset tokens in API responses.
- `upload.max_size` — maximum upload size in bytes (default 5MB).
- `upload.allowed_types` — an array of allowed MIME types for uploads (default images only).
- `cookie` — session cookie options: `secure`, `httponly`, `samesite`, and `lifetime`.
- `allowed_origins` — optional array of allowed CORS origins; when empty the API allows `*`.

Make sure to set `cookie.secure` to true when using HTTPS in production, and restrict `allowed_origins` to your site domain(s).

	SMTP / Email configuration
	--------------------------
	You can configure SMTP in `config.php` to enable password reset emails (PHPMailer is included via Composer). Open `config.php` and set the `smtp` section:

	- `smtp.host` - your SMTP host (e.g. smtp.yourhost.com)
	- `smtp.port` - usually 587 (TLS) or 465 (SSL)
	- `smtp.user` - SMTP username (leave blank to attempt unauthenticated SMTP)
	- `smtp.pass` - SMTP password
	- `smtp.secure` - `tls` or `ssl` (or empty for no encryption)
	- `smtp.from_email` - the from address used in reset emails
	- `smtp.from_name` - the from display name

	If SMTP is configured and PHPMailer is available (run `composer install`), the API will send reset emails. If SMTP is not configured the API will return the reset token and URL in the response for testing (do not do this in production).

Dreamhost-specific notes:
- Upload the repository into `~/domains/yourdomain.com/public_html/consequences/` or a subdirectory.
- Create a MySQL database via Dreamhost Panel and run `migrations.sql` in phpMyAdmin.
- Make `uploads/` writable by PHP: `chmod 775 uploads`.
- To add a cron job: Dreamhost panel → Domains → Goodies → Cron Jobs. Use a command similar to:

	php /home/username/domains/yourdomain.com/public_html/consequences/cron.php

Testing locally:
- If you have PHP and MySQL locally, update `config.php` to point to your local DB, run `migrations.sql`, then run a built-in PHP server for quick testing:

	php -S localhost:8000 -t .

Open `http://localhost:8000/index.php`.

If you want, I can now:
- Add email invite support with PHPMailer.
- Implement a nicer animated kid UI with sound effects and confetti.
- Harden security (auth, CSRF tokens, rate limits).


Notes and next steps:
- This is a scaffold to get you started. After you deploy and test, I can add more features (email via SMTP using PHPMailer, image resizing, full security hardening, richer UI and animations, unit tests).
Primary carer enforcement
-------------------------
Some operations (creating kids, inviting carers, and creating new carer accounts) are restricted to the "primary" carer. The API enforces this by checking the logged-in carer's `is_primary` flag. Make sure the primary carer account is set in your `carers` table (the first registered carer can be marked primary).

Email queue & secure downloads
------------------------------
This repo includes a small DB-backed email queue and a worker script for reliability:

- Add the `email_queue` table via `migrations.sql`.
- Use `lib/mailer_queue.php::enqueue_email()` to queue emails (reset invites already enqueue).
- Run the worker regularly (cron or systemd) to send outgoing mail:

	php scripts/process_mail_queue.php

Uploads are placed in `storage/uploads/` (outside the webroot) and served through `download.php` using HMAC-signed URLs. Set `secret_key` in `config.php` to a secure random string. The worker and queue are intentionally simple; for production you may prefer a more robust queue (Redis, RabbitMQ) and retry/backoff logic.
