# Child Vaccination Tracking System

A full-stack PHP and MySQL application for tracking child immunization schedules, reminders, and reporting across administrators, parents, and health workers. The interface uses Bootstrap 5 with a responsive sidebar layout and session-based authentication.

## Features

- User registration (parents) and role-based login for `admin`, `parent`, and `health_worker`
- Secure password storage with `password_hash` / `password_verify` and prepared PDO statements
- Child profiles with automatic vaccination schedule generation from the master vaccine list
- Status engine for each dose: `pending`, `upcoming` (due within the next seven days), `missed`, and `completed`
- In-app reminders stored in MySQL with duplicate protection and read tracking
- Admin tools for users, vaccines, assignments, and filtered reports
- Health worker tools for assigned children, due lists, missed follow-ups, and dose completion with remarks

## Technology

- PHP (core, sessions)
- MySQL / MariaDB
- PDO with prepared statements
- Bootstrap 5 (CDN) and lightweight custom CSS/JS
- Apache friendly structure for XAMPP

## Folder structure

```text
child-vaccination-tracking-system/
├── admin/
├── parent/
├── health_worker/
├── assets/
├── config/
├── database/
├── includes/
├── index.php
├── about.php
├── login.php
├── register.php
├── logout.php
├── install.php
├── 404.php
└── README.md
```

## Database setup

1. Start **MySQL** from the XAMPP control panel.
2. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
3. Import `database/child_vaccination.sql` using the Import tab (this creates the `child_vaccination` schema, tables, and seed vaccines).

Alternatively, from a shell:

```bash
mysql -u root -p < database/child_vaccination.sql
```

Default connection settings live in `config/database.php` (host `127.0.0.1`, user `root`, empty password, database `child_vaccination`). Adjust these values if your environment differs.

## Seed users and sample child

The SQL file intentionally **does not** embed bcrypt password hashes (they are salted per installation). After importing the schema:

1. Copy the project folder to `C:\xampp\htdocs\child-vaccination-tracking-system` (or another directory served by Apache).
2. Visit `http://localhost/child-vaccination-tracking-system/install.php` once.
3. Click **Run install** to create:
   - Admin `admin@example.com` / `admin123`
   - Parent `parent@example.com` / `parent123`
   - Health worker `worker@example.com` / `worker123`
   - Sample child **Aarav Sharma** linked to the parent and assigned to the worker, with generated vaccination rows and reminders.

If the installer reports that it is already complete, the accounts are present and you can go straight to `login.php`.

## Application base URL (`APP_BASE`)

`config/app.php` **auto-detects** the correct base path by comparing your Apache `DOCUMENT_ROOT` with the project folder on disk. That way links work whether the app lives at `http://localhost/child-vaccination-tracking-system/` or at the document root.

If a reverse proxy, symlink, or unusual layout breaks detection, set the manual override in `config/app.php`:

```php
$appBaseOverride = '/your-subfolder'; // or '' for site root
```

## Cursor workspace root

Open this project as the workspace folder so paths, search, and terminals line up with the tree above:

**File → Open Folder…** → select the `child-vaccination-tracking-system` directory (the folder that contains `index.php`, `config/`, `admin/`, etc.).

If the project still lives under `.cursor/projects/empty-window/child-vaccination-tracking-system`, open that path, or copy the folder into `htdocs` and open the copy—`APP_BASE` will follow wherever Apache actually serves the files from.

## Running locally (XAMPP)

1. Ensure **Apache** and **MySQL** are running in XAMPP.
2. Place the project under `htdocs` as described above.
3. Import the SQL file and run `install.php` once.
4. Browse to `http://localhost/child-vaccination-tracking-system/`.

## Default login credentials

After running `install.php`:

| Role          | Email               | Password   |
|---------------|---------------------|------------|
| Admin         | admin@example.com   | admin123   |
| Parent        | parent@example.com  | parent123  |
| Health worker | worker@example.com  | worker123  |

Change these passwords immediately in any shared or production environment.

## Main modules

- **Public site** (`index.php`, `about.php`) introduces the program and links to authentication.
- **Admin module** manages users (parents and workers), vaccines, child assignments to workers, and consolidated reporting.
- **Parent module** maintains children, views schedules/history, and works with reminders.
- **Health worker module** focuses on assigned children, updating vaccination records, and monitoring due or missed doses.

## Future enhancements

- SMS and email reminder integration
- PDF vaccination certificates and printable cards
- QR codes for digital vaccination records
- Dedicated mobile applications
- Multi-language support
- Appointment booking with clinics
- Integration with national or regional immunization registries

## Important notes

- Always keep `install.php` disabled or removed on production servers after first use.
- Status values are recalculated whenever dashboards and listings run `syncVaccinationRecordStatuses`, keeping UI data aligned with calendar rules.
- Changing a child’s date of birth as a parent regenerates that child’s vaccination rows.

## License

This sample project is provided as-is for educational and prototyping purposes.
