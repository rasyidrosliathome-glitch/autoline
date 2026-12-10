# Phase 7 installation
1. Back up the project and export autoline_db. Stop concurrent use during installation.
2. Copy autoline contents into C:\laragon\www\autoline. Replace admin/index.php.
3. Import database/phase7_admin.sql in phpMyAdmin. This adds audit_logs only.
4. Sign in as administrator and open /autoline/admin/index.php.
5. Verify overview counts against phpMyAdmin. Open Appointments and confirm/assign a new booking.
6. Create a test mechanic and inventory officer with unique emails and passwords of 12-72 bytes. Verify login, edit details, deactivate/reactivate, reset password and test login again. Existing sessions are not revoked by password reset alone.
7. Edit a test customer, verify vehicle directory. Create a test workshop and service; check customer booking options, then deactivate them.
8. Verify inventory and purchase reports; compare quotation totals and mechanic completion counts with database. Download each CSV and print reports from browser.
9. Verify audit logs contain successful administrative changes, not passwords. Test customer and mechanic access to admin pages (403), anonymous access (login), invalid CSRF (403).
10. Check existing portals and commit only source files, not backups, credentials or uploads.
Limitations: no payment processing, job application management, role editing, photo directory, report date filters, or session revocation on password reset. Reports are all-time, audit is administrative mutations only, latest 500 displayed. No live database/browser testing performed. No existing tables deleted or modified.
