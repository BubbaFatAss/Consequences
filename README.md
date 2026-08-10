# Consequences — Parent/Carer-Kid Consequences App

This is a minimal PHP + MySQL web app scaffold for Dreamhost Shared Hosting.

Goals:
- Primary Carer view: manage kids and carers, send invites (email/QR)
- Carer view: manage actions (description, positive/negative consequences), star system, chat/photos
- Kid view: token/QR-based login, persistent 12-month cookie, animated UI and thumbs up/down
- Background cron job to auto-pass/fail actions with end dates

This repo contains a working skeleton. Edit `config.php` to point to your database and domain, run the SQL in `migrations.sql`, upload to Dreamhost (public_html or a subdirectory), and set the cron job as described.

Files:
- `config.php` — DB and site config
- `db.php` — PDO helper
- `api.php` — REST-ish endpoints for clients
- `index.php` — landing / login
- `admin.php` — primary carer dashboard (basic UI)
- `carer.php` — carer dashboard (basic UI)
- `kid.php` — kid view (token based)
- `uploads/` — public uploads directory (create and chmod 755/775)
- `migrations.sql` — SQL to create tables
- `cron.php` — run daily to auto-close actions
- `assets/` — CSS/JS and small audio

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
