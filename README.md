# Records Management System (Practice Project)

A small web app for registering, tracking, and retrieving incoming and outgoing office records. I built it to practice the kind of work a city government records office needs: keeping documents organized, searchable, and traceable.

> This is a learning project, not production software. It contains no real records.

## What it does

| Feature | Status |
|---|---|
| Database design (users, records, categories, attachments, actions, access logs) | Done |
| Login, logout, and role-based access (admin, records officer, staff) | Done |
| Register incoming and outgoing records with reference numbers | Planned |
| Classification and indexing by category | Planned |
| Upload and attach documents (PDF, Word, Excel, images) | Planned |
| Search and retrieval | Planned |
| Status tracking and history | Planned |
| Actions and remarks on each record | Planned |
| User account management | Planned |
| Basic reports | Planned |

## Tech stack and why

- **PHP**: simple to host, widely supported, and easy for a small team to maintain.
- **MySQL**: records are structured and related to each other (a record has many attachments and actions), which fits a relational database.
- **HTML and CSS**: no build tools needed, so it runs on ordinary office computers.
- **XAMPP** (for local development): one install gives Apache, PHP, and MySQL.

## Design decisions

- **Files on disk, details in the database.** Uploaded files are saved in a server folder with random names. The database stores only the details (original name, type, size, checksum). This keeps the database small and fast.
- **Files are never served directly.** Downloads go through a script that checks the user is logged in and allowed to see that record, then logs the access.
- **History is never overwritten.** Every status change or remark adds a new row, so each record has a full audit trail.
- **Passwords are hashed**, all queries use prepared statements, and output is escaped to prevent common attacks.
- **Records are archived, not deleted**, since government records usually must be kept.

## Setup

1. Install [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.
2. Copy this project into `C:\xampp\htdocs\records\`.
3. Open `http://localhost/phpmyadmin`, go to the **SQL** tab, and run `database/schema.sql`.
4. Copy `config.sample.php` to `config.php` and fill in your database details.
5. Edit the password in `setup_admin.php`, open `http://localhost/records/setup_admin.php` once to create the first admin, then **delete that file**.
6. Go to `http://localhost/records/login.php` and log in.

## Project structure

```
records/
├── config.sample.php   settings template (copy to config.php)
├── auth.php            login and role helper functions
├── login.php
├── logout.php
├── dashboard.php
├── setup_admin.php     one-time first admin creation (delete after use)
├── database/
│   └── schema.sql      full database design
└── storage/            uploaded files (not tracked in Git)
```

## Security notes

- `config.php` and everything in `storage/` are excluded from Git.
- Change the default admin password immediately.
- For any real use, run it over HTTPS and set stricter database credentials than the XAMPP defaults.

## Roadmap

- Record registration with reference numbers (e.g. `IN-2026-0001`)
- Secure file upload and download
- Search and filters
- Status history and remarks
- Reports
- Full-text search inside documents (later upgrade)

## Author

Built by <your name> as interview preparation and a hands-on exercise in system analysis and design.