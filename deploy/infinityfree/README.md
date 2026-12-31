# Autoline at https://autoline.rf.gd/

This is a separate, root-mounted PHP 8.4 build for a **demonstration with synthetic data only**.
No hosting login, FTP transfer or database write happens when you build it. Do not publish
a database containing actual customers, staff, applicants, résumés, photographs or payment
records. Code changes cannot anonymize a database already imported.

## 1. Close access and prepare a demo database

- If the original export was already imported, keep the application inaccessible. If an
  old site exists, take it offline **before** working on the database. Back up privately,
  then use a separate, clean database with matching structure and synthetic fixtures only.
  Review the old database and remove sensitive copies from the host when safe to do so.
  Never put a dump, backup or a populated settings file in Git, htdocs, issues or chat.
- Use the complete, current schema. The base SQL alone is incomplete. Do not run the
  historical scripts, demo seeds or cleanup SQL against live data. The current schema
  check expects 39 tables and selected scheduling and supplier fields. Check a clean local
  copy with `php scripts/check_system.php`. A successful import alone does not test logins.
- Use a fresh local demo database to create new role accounts with unique passwords and
  synthetic details. Never reuse seeded credentials, local password hashes or existing
  session data. Keep only the necessary nonpersonal reference rows and synthetic fixtures.
  Export that database privately with phpMyAdmin, without CREATE DATABASE, USE, grants
  or server-specific definers. Select the assigned database in the hosting panel before
  importing. Confirm all tables, indexes and role relationships. Do not import again over
  existing data. Never upload SQL through the website or FTP.
- In the hosting panel select PHP 8.4, disable Display Errors, check PDO MySQL, Fileinfo
  and iconv, and activate a valid certificate for the exact hostname before testing.
  Do not expose a phpinfo page or a database tester. The host must support HTTPS and
  mod_rewrite, including nested .htaccess files.

## 2. Build from GitHub, not your working Laragon folder

After review, download **Code > Download ZIP** for the reviewed GitHub branch or merged
commit. Extract locally into a fresh directory outside the web root. From the project
root run these commands in Windows Terminal (Python 3.10+; no pip packages):

```powershell
py -3 deploy/infinityfree/test_build.py
py -3 deploy/infinityfree/build.py
```

On macOS or Linux use `python3` instead of `py -3`. If PHP CLI is on PATH the tests
also run PHP lint. The builder refuses to overwrite a previous release. Move the old
folder aside if rebuilding; do not keep secrets there. It never needs a password,
a local .env file, a database or a network connection.

Only **dist/infinityfree/htdocs/** is for the host. The manifest lists runtime code,
styles, scripts and referenced public images. Update it deliberately for new features.
Never upload the repository, build scripts, local .htaccess or placeholder template.
Laragon keeps its original .env, cookie path, database class and /autoline/ URLs.
A raw GitHub source ZIP is not deployable at the domain root.

## 3. Upload while closed

1. Back up the previous site and database privately. Open the domain's actual htdocs
   directory. Confirm it is the right domain. Remove any default placeholder index
   only after saving a copy. Do not overlay a previous checkout or leave obsolete files.
2. Upload the **contents** of the generated htdocs, not the enclosing folder, by File
   Manager or an FTP client. Include hidden .htaccess files at the root, config, includes,
   uploads and uploads/vehicles. Transfer rules first. Don't replace a protected parent
   .htaccess. Make uploads/vehicles writable by PHP, not world-writable. No local
   vehicle photos are copied. Use fresh demo uploads, not existing user files.
3. Before entering credentials, test HTTPS in a normal browser. The app should be
   unavailable (503) without configuration. Place a harmless temporary file named
   probe.jpg in uploads/vehicles and a probe.css in config, then request each over
   HTTPS. Confirm neither file's contents can be retrieved, even when logged in.
   Delete both probes. Stop if either is served, if PHP source downloads, if redirects
   loop, or if HTTPS is not valid. Do not weaken the guards or use HTTP for login.
4. Only in the hosting File Manager, **create htdocs/config/hosting.php** from
   [hosting.example.php](hosting.example.php). Preserve the first PHP line and guard.
   Keep enabled false for now. Enter the full assigned MySQL host, database name, user
   and password from the account's MySQL details. Not localhost, the site domain, root,
   or the client-area password. Escape backslashes and single quotes in single-quoted
   PHP strings. Use the online editor only after confirming PHP and access protection;
   never use a public backup extension or commit a real settings file.
5. Leave public_forms false. Once the data and access checks pass, change enabled to
   true (boolean, not a string) on the server only. If you intentionally test registration,
   contact or careers, enable public_forms only during controlled testing with fictional
   inputs. Turn it off afterwards. Login remains available with the flag off.
   This switch does not restrict who can reach the login page.

## 4. Verify before sharing

- Check the root home page and CSS, sign-in and logout, cookies (Path=/, Secure,
  HttpOnly, SameSite=Lax), role switching and the four workspaces. An unrelated
  customer must not see another customer's vehicles, photos, bills or PDFs.
- Check a booking, assignment, quotation approval, parts deduction and simulated
  invoice. Verify Malaysian dates and time slots. Verify a small synthetic photo
  through authorized routes. Test download privacy. Do not use real card data.
- The hosted build replaces the public team directory with a notice, omits the public
  staff-photo endpoint, and replaces shell-based backup with admin-only guidance.
  Use phpMyAdmin for private exports. If staff photos need to be public later,
  design explicit consent and a separate reviewed public directory first.
- If the homepage loads but login fails, verify the exact hosted database settings,
  assigned schema, active test account, role mappings and PHP extensions in the panel.
  Check upload limits and max_allowed_packet for photo/blob operations. Do not
  expose exception messages to diagnose failures. An HTTP 503 can also mean an
  extension, PHP setting or server-only file is missing. Check for absent .htaccess
  files, HTTP redirect loops or a certificate problem separately.
- For rollback, set enabled to false, keep private uploads and settings secure,
  restore the last verified matching build and demo database, then repeat checks.
  No rollback, backup or schema change is performed by this builder.

## Audit notes and limits

- Source links, stylesheet URLs, notification links, redirects and the session cookie
  assumed the Laragon subfolder. Only the hosted output changes to root URLs.
- Hosted configuration never reads Laragon's .env, uses local DB defaults or invokes
  server executables. MySQL PDO uses utf8mb4, native prepares, no multi-statements and
  a +08:00 session offset. A missing/disabled or malformed configuration fails closed.
  Connection errors return a generic response. Avoid logging database exceptions.
- CLI utilities, seed accounts, SQL, ignored files, uploaded content, employee
  portrait assets, Git history and hosting credentials are not package inputs.
  PHP guards supplement rewrite protection. Static uploads still require the
  server-side access rules; do not publish if the probe test fails.
- No live account, SSL, Apache configuration, remote database or production data
  was tested. The capstone is not a production security certification. Login
  backoff is session-based, not a global rate limit. Use fresh demo-only passwords,
  keep the demo short-lived, and arrange server-side abuse protection and further
  authorization testing before collecting real data.
