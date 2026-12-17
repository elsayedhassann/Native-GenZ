# Native GenZ - Freelance Job Listing Platform

A PHP/MySQL web app where users publish services/projects, browse them by department, search, and comment.
Two roles: **hire** (client) and **job_seeker** (freelancer). Built by the GenZ team as a university project.

## Features
- Register / login, editable profile with picture
- Publish projects with department, price and experience
- Browse by department, keyword search (projects and people)
- Comments on projects, public profile pages

## Tech
PHP 8 (OOP), MySQL/MariaDB (`mysqli`), HTML/CSS/JS. The ER diagram is in `DATABASE/EER.png` and the MySQL Workbench model in `DATABASE/job_listing.mwb`.

## Run locally
1. Install XAMPP (PHP 8+, MariaDB) and copy the project into `htdocs`.
2. Create a database named `job_listing` (forward-engineer it from `DATABASE/job_listing.mwb`).
3. Check the credentials in `config.php` (use a dedicated DB user outside local testing).
4. Open `http://localhost/native-genz/index.php`.

## Security notes
The code was reviewed and hardened as a secure-coding exercise:

| Issue | Risk | Fix |
|---|---|---|
| SQL built by string concatenation | SQL injection (login bypass, data theft) | Prepared statements with bound parameters everywhere |
| Unsalted MD5 passwords | Fast offline cracking | `password_hash()` / `password_verify()`; legacy MD5 accounts upgraded on next login |
| Unescaped database output | Stored XSS in projects, comments, names | `htmlspecialchars()` via an `e()` helper on all output |
| Upload kept the client file name, no checks | Web shell upload, overwriting files | Size limit, real image check (`getimagesize`), random file name |
| Search returned full user rows | Password hash exposure | Search selects public columns only |
| Pages/handlers trusted the session blindly | Errors and unauthenticated writes | Central `current_user()`; handlers require login and POST |
| Redirect to the `Referer` header | Open redirect | Whitelist of known pages |
| No session regeneration | Session fixation | `session_regenerate_id(true)` after login |
| `unserialize()` on session data | Object injection | `allowed_classes` restricted |

Still to do for production: CSRF tokens, login rate limiting, HTTPS-only cookies, non-root DB user.
