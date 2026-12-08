# Asset Manager

A small web app to track company equipment: who holds which laptop, phone or monitor, in which department, and whether it is working.
Built with **PHP 8, MySQL (PDO), JavaScript and CSS**. English, French and Arabic (right-to-left) are supported.

> Demo with fake data: the people, serial numbers and departments are invented. No real company data or passwords are included.

![Login](docs/login.png)

## Features
- Two roles: **admin** (manage everything) and **user** (search and report)
- Departments, people and materials, with give / take back history
- **Search** by person, department or serial number, with all materials of a person as a list
- **Export** to Excel or CSV, with filters (type, department, in use / free, condition)
- **QR labels**: print a label for each item; scanning it with a phone opens the item page
- **Inventory check**: mark an item as checked, or report a problem (broken, lost, missing part); admins mark problems as solved
- Printable **handover sheet** for each person
- Light and dark mode, EN / FR / AR with RTL layout
- Security basics: hashed passwords, CSRF tokens, login lockout after failed attempts, idle logout, prepared SQL statements

| Search | Item page | QR labels |
|---|---|---|
| ![Search](docs/search.png) | ![Item](docs/item.png) | ![QR labels](docs/qr-labels.png) |

## Run it on your computer (XAMPP)
1. Copy this folder to `C:\xampp\htdocs\asset_manager\`.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin create a database (for example `asset_manager`, collation `utf8mb4_unicode_ci`).
4. Open it, go to the **SQL** tab, paste `schema.sql`, click Go. Then do the same with `demo-data.sql`.
5. Copy `db.example.php` to `db.php` and fill in your database name, user and password.
6. Open `http://localhost/asset_manager/`.

## Demo logins
| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `Demo-Admin-2026` |
| User | `user` | `Demo-User-2026` |

Change these passwords (Manage → User accounts) before using the app for anything real.

## Put it online (free PHP + MySQL hosting)
GitHub Pages cannot run PHP, so GitHub only stores the code. For a live demo use any host that offers PHP and MySQL:
1. Create the database in the host's control panel and import `schema.sql`, then `demo-data.sql`.
2. Upload the files (not the `docs` folder) to the `htdocs` / `public_html` folder.
3. Create `db.php` on the host from `db.example.php` with the host's database details.
4. Open the site and log in with the demo account.
5. In **Export → QR labels** set the address written in the QR codes to your public site address.

## Files
| File | Purpose |
|---|---|
| `login.php`, `auth.php`, `logout.php` | login, sessions, roles, lockout |
| `manage.php`, `departments.php`, `materials.php`, `people.php`, `users.php` | admin pages |
| `link.php` | give / take back materials |
| `search.php`, `export.php` | search and Excel / CSV export |
| `labels.php`, `qr.js`, `item.php` | QR labels and the page a scan opens |
| `handover.php` | printable handover sheet |
| `lang.php`, `qrlang.php` | translations |
| `theme.js`, `style.css` | look, dark mode, animations |
| `schema.sql`, `demo-data.sql` | database structure and fake data |

## Security note
`db.php` holds your database password and is listed in `.gitignore`. Never commit it.
