# Setup

How to run PUPSPC Events Hub on your computer (XAMPP) and on InfinityFree.

Requirements: PHP 8.0 or newer with the `pdo_mysql`, `mbstring` and `gd` extensions (all on by default in XAMPP and InfinityFree), and MySQL or MariaDB.

Everything the site needs is already in the repository. There is nothing to install with Composer or npm.

---

## 1. Local setup with XAMPP

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy the contents of the repository's `htdocs/` folder into a folder inside XAMPP's `htdocs`, for example `C:\xampp\htdocs\explicit\`.
3. Open phpMyAdmin at <http://localhost/phpmyadmin>.
   1. Click **New**, name the database `explicit_events_hub`, choose `utf8mb4_unicode_ci`, and click **Create**.
   2. With the new database selected, open the **Import** tab, choose `database/explicit_events_hub.sql`, and click **Import**.
      (Importing `database/schema.sql` and then `database/seed.sql` gives the same result.)
4. In `explicit\config\`, copy `config.example.php` to `config.php` and edit it:
   - `BASE_URL`: the folder the site lives in, without a trailing slash. For `http://localhost/explicit/` use `'/explicit'`.
   - `DB_HOST` `localhost`, `DB_NAME` `explicit_events_hub`, `DB_USER` `root`, `DB_PASS` empty (XAMPP defaults).
   - Keep `APP_ENV` as `'development'` while working locally.
5. Open <http://localhost/explicit/test-db.php>. It should say it connected and list row counts for every table.
6. Open <http://localhost/explicit/> and log in with a demo account (below).

If the site is in a subfolder, the friendly 403/404 pages need one more change: in `htdocs/.htaccess`, change `ErrorDocument 403 /403.php` to `ErrorDocument 403 /explicit/403.php`, and the same for 404.

The QR scanner on the check-in page needs camera access, which browsers only allow on `https://` sites or on `localhost`. On another device in the same network, type the ticket code instead, or test on the live HTTPS site.

---

## 2. Deploy to InfinityFree

1. Create a hosting account and a website in the InfinityFree client area. Turn on the free SSL certificate for the domain (needed for the camera scanner), and wait until `https://your-domain/` loads before uploading. The site's `.htaccess` sends every `http://` visit to `https://`, so it is unreachable until the certificate is active.
2. In the control panel, open **MySQL Databases** and create a database. Note the **MySQL host name**, **database name**, **user name** and **password** shown there. They are different from localhost.
3. Open **phpMyAdmin** from the control panel, select the new database, and import `database/explicit_events_hub.sql` from the **Import** tab.
4. On your computer, prepare `htdocs/config/config.php` from `config.example.php`:
   - `APP_ENV` `'production'` (hides PHP errors from visitors; they are still logged).
   - `BASE_URL` `''` (InfinityFree serves the site from the domain root).
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`: the values from step 2.
5. Upload the **contents** of the repository's `htdocs/` folder into the site's `htdocs/` folder, using the InfinityFree **File Manager** or an FTP client such as FileZilla (the FTP details are in the control panel). Upload the `.htaccess` files too; some FTP clients hide files that start with a dot.
6. Delete `htdocs/test-db.php` from the server. It only works in development mode, but it should not be deployed.
7. Visit the site and run the checklist in REQUIREMENTS.md Section 10.

### Checks after deploying

- `https://your-domain/config/config.php` and `https://your-domain/includes/` must show the 403 page.
- `https://your-domain/uploads/banners/` must not list files.
- `http://your-domain/` must redirect to `https://your-domain/`.
- Log in as the super admin and change the demo passwords, or delete the demo accounts, before real students use the site.

---

## 3. Demo accounts

All demo data is fictional.

| Role | Email | Password |
|---|---|---|
| Super admin | `admin@explicit.test` | `Admin@12345` |
| Super admin | `admin2@explicit.test` | `Admin@12345` |
| Org admin (ARMS) | `arms.admin@explicit.test` | `OrgAdmin@12345` |
| Student | `student1@explicit.test` to `student4@explicit.test` | `Student@12345` |
| Student (deactivated) | `student5@explicit.test` | `Student@12345` |

Students log in at `/login.php`; admins at `/admin/login.php`. ARMS starts inactive: activate it under Admin, Organizations to show the multi-organization features.

---

## 4. Troubleshooting

| Problem | Fix |
|---|---|
| "Missing config/config.php" | Copy `config.example.php` to `config.php` in `htdocs/config/`. |
| "Database connection failed" | Check the four `DB_*` values. On InfinityFree the host is not `localhost`. |
| Links go to the wrong place or styles are missing | `BASE_URL` does not match the folder the site is in. |
| "This form has expired" on every submit | The session cookie is not being kept. Check `BASE_URL`, and that the browser allows cookies for the site. |
| Uploading a banner shows "too large" | Banners are limited to 2 MB and logos to 1 MB. Some hosts also cap uploads at 2 MB. |
| Camera does not start on the check-in page | The site must be opened over HTTPS (or on localhost), and the browser must be allowed to use the camera. The manual code box always works. |
| Blank page or "Something went wrong" | Set `APP_ENV` to `'development'` temporarily to see the error, or check the host's error log. |

---

## 5. Resetting the demo data

Re-import `database/explicit_events_hub.sql`. This drops and recreates every table, so all registrations and changes are lost. Uploaded images in `htdocs/uploads/` are not removed by the import; delete them by hand if you want a clean start.
