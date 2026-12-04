# Tenacity Student Information System (T-SIS)

**Tagline:** Organizing Student Records, Simplifying Training Management.  
**Institution:** Tenacity Skills Training Institute and Assessment Center, Inc. — Aringay, La Union, Philippines  
**Developer:** Syra Mae Madriaga | **Section:** BSIT - C1

## Technology Stack
- **Local Server:** XAMPP (Apache + MySQL)
- **Backend:** PHP (MySQLi, prepared statements, sessions)
- **Database:** MySQL / phpMyAdmin
- **Frontend:** HTML, CSS, JavaScript, Bootstrap 5, Bootstrap Icons

## Project Structure
```
t_sis/
├── admin/          # Admin pages (dashboard, trainees, programs, enrollments, users, search, reports)
├── trainer/        # Trainer pages (dashboard, trainee list, attendance, assessments)
├── student/        # Student pages (dashboard, profile, programs, attendance, assessments)
├── assets/css/     # Styles
├── assets/js/      # Client-side scripts
├── config/         # db.php database connection
├── database/       # tsis_db.sql import file
├── includes/       # Shared auth, layout, header/footer/sidebar
├── index.php       # Login page
└── logout.php
```

## Setup (XAMPP / localhost)
1. Install/start **XAMPP** and open **XAMPP Control Panel**.
2. Start **Apache** and **MySQL**.
3. Copy/place the project folder in `C:\xampp\htdocs\`. The required folder name is `tsis` (`C:\xampp\htdocs\tsis`), URL `http://localhost/tsis/`.  
   This workspace may be named `t_sis`; the app detects its base path dynamically, so `http://localhost/t_sis/` also works. For the exact required URL, rename/copy the folder to `tsis`.
4. Open **phpMyAdmin**: `http://localhost/phpmyadmin`.
5. Import `database/tsis_db.sql` (creates `tsis_db`, tables, relationships, and sample accounts).
6. Open the app in a browser: `http://localhost/tsis/` (or your folder name).
7. Log in with a demo account.

## Default Demo Accounts
| Role | Email | Password |
|------|-------|----------|
| Administrator | admin@tsis.local | Admin@123 |
| Teacher/Trainer | trainer@tsis.local | Trainer@123 |
| Student/Trainee | student@tsis.local | Student@123 |

> Change default passwords after first login in a production-like setup.

## Database Configuration
`config/db.php` defaults:
- Host: `localhost`
- User: `root`
- Password: *(blank)*
- Database: `tsis_db`

## Role Permissions
- **Student/Trainee:** View own profile, enrolled programs, attendance, and assessment results. No edit/admin access.
- **Teacher/Trainer:** View trainee list/search, record/update attendance, record/manage assessments. No admin user/program management.
- **Administrator:** Manage trainees, training programs, enrollments, user accounts/roles, search records, printable reports.

## Security
- Password hashing via `password_hash` / `password_verify`
- PHP session authentication
- Server-side role-based authorization (`require_role`)
- Prepared statements for database queries
- Input validation and output escaping
- Students restricted to their own linked trainee records

## Notes
- No online payment, video conferencing, or separate mobile app (out of scope).
- Printable reports available in Admin > Printable Reports; use browser Print.

## Deployment (Netlify + PHP hosting)

Netlify is a **static** host and cannot execute PHP or connect to MySQL, so the
application itself must run on PHP hosting (e.g. Hostinger) with a hosted MySQL
database. The Netlify site only forwards traffic to that host.

1. **PHP host:** upload this project, import `database/tsis_db.sql`, and set the
   database credentials (environment variables `DB_HOST`, `DB_USER`, `DB_PASS`,
   `DB_NAME`, or edit the fallbacks in `config/db.php`).
2. **Netlify:** edit `netlify/_redirects` and replace `YOUR-PHP-HOST.example.com`
   with the PHP host domain. `netlify.toml` publishes only the `netlify/` folder.
3. **Deploy:** connect the Netlify site to this GitHub repository (publish
   directory `netlify`, no build command) or redeploy the site.
4. **Verify:** open `https://tsisedu.netlify.app/` and confirm it reaches the
   login page, then log in to confirm sessions work.

`netlify/_redirects` documents a reverse-proxy alternative that keeps the
`netlify.app` address; it is not the default because proxied responses can lose
PHP session cookies.