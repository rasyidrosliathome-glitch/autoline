# Autoline

Autoline is a PHP and MySQL workshop management system capstone project.

## Private capstone demo on Vercel

[Full-system setup and verification](deploy/vercel/README.md) uses a separate hosted database, a custom PHP 8.4 adapter and synthetic records only. Do not upload your local SQL export or credentials. Laragon is unchanged.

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
