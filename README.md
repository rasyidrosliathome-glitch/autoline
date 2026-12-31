# Autoline

Autoline is a PHP and MySQL workshop management system capstone project.

## Local development
1. Install and start Laragon with Apache and MySQL.
2. Place this project in `C:\laragon\www\autoline`.
3. Import `database/autoline_db.sql` using phpMyAdmin.
4. Check the local `.env` file and update database settings if needed.
5. Open `http://localhost/autoline`.

## Stack
- Core PHP
- MySQL / phpMyAdmin
- HTML, CSS and JavaScript
- Bootstrap may be introduced as needed

## Security
- Never commit `.env`.
- Use password hashing (`password_hash`) and verification (`password_verify`).
- Use PDO prepared statements for database queries.
- Validate uploaded files and store uploads safely.

## InfinityFree demonstration
See [the hosted build and rollout checklist](deploy/infinityfree/README.md).
Use the generated web root only. Never upload this checkout or a local database dump.
