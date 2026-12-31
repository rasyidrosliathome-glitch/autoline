# Autoline on Vercel | full capstone demo

Use this deployment for a private, non-commercial demonstration with fictitious records. Keep Laragon working as your fallback. This is a custom adapter, not a first-party PHP runtime. It has not been verified on the live Vercel or TiDB infrastructure. Do not use it for a real workshop, payments or real customer information.

## 1. Start privately

1. Keep GitHub **private**. Check tracked files, history and access before connecting a host. If you ever added database dumps, uploads, passwords or keys, remove private material from the source and history and rotate exposed credentials first. Ignore rules cannot erase old commits. Do not import a previous hosting database, a Laragon backup, photos, CVs, diagnostic logs or customer records.
2. Review this pull request against main. This is a separate alternative to the InfinityFree changes. Do not combine the deployment instructions. Do not import the raw repository as a static site. The local database configuration and Laragon entry points remain unchanged.
3. For a GitHub production deployment, merge only after review, then pull that version on your own computer. Alternatively test this branch in a separate isolated project, setting it as that project's production branch. Do not send passwords or a database screenshot to chat.

## 2. Prepare the hosted database

1. In [TiDB Cloud](https://tidbcloud.com/), choose **Starter**, the free option, for an isolated test instance. Prefer Singapore if available. Keep the spending limit at the free setting. If the console requires paid capacity, a card or paid networking, stop and check before proceeding. Free quotas are limited, especially with images, PDFs and frequent sessions. This is MySQL-compatible TiDB, not Oracle MySQL. It is separate from InfinityFree. A reachable TLS-enabled MySQL host is another option.
2. In the SQL editor create an empty database named **autoline_demo**, select it, then run [schema.sql](schema.sql) **once in that empty database only** using the console's database owner. Run the entire script, including the foreign keys and final reference statements. This script creates the 39 application tables, 2 hosted storage tables and a small service menu. Do not run old phase scripts, cleanup routines or an export from a working workshop. If any statement fails, stop and review that error. Do not force past failed constraints or rerun over existing records.
3. From the project root, run the following locally in a Laragon Terminal with PHP 8.4. It does not connect to the database.

~~~text
php deploy/vercel/demo.php
~~~

4. Open the newly generated **autoline-private-...** folder inside your private Windows user home folder. Keep it outside the checkout and out of shared/cloud folders. Run only **demo.sql** in the database console. Keep **logins.txt** on your computer. It contains a random browser gate password and four distinct temporary app logins. Never commit, publish, print in logs or share these files. The installer is CLI-only and is not included in the function. To repeat setup, use a different empty database.
5. Check using the console:

~~~sql
SELECT COUNT(*) AS tables_ready FROM information_schema.tables WHERE table_schema=DATABASE();
SELECT COUNT(*) AS profiles_ready FROM users;
SELECT COUNT(*) AS role_links FROM user_roles;
~~~

Expected: **41**, **4**, **4**. Confirm each workspace opens before relying on the demonstration. If your local app is newer than this branch, review the schema for differences before using it.
6. Use the provider's connection instructions to create a separate application user restricted to SELECT, INSERT, UPDATE and DELETE on the demo database. No global privileges or schema changes. Use the provider's public TLS hostname, port and full SQL username (including any required instance prefix). Do not use localhost, the owner account or a root login. The endpoint must allow Vercel's outbound connections; do not make an existing private database public for this. If your provider requires a fixed outgoing IP or a different CA bundle, stop and verify compatibility.

## 3. Connect GitHub to Vercel

- Use a personal Vercel Hobby account for eligible non-commercial use. Import the GitHub repository from **Add New > Project**. Keep the root at the repo root. Framework: **Other**. Select Node **22.x**, Linux x64. Do not set a static output directory or override the commands in vercel.json. Keep system environment variables enabled for VERCEL_ENV. GitHub deployments should run the install and Python build from the repository.
- Use the assigned HTTPS **.vercel.app** URL. The InfinityFree subdomain and database do not move. Don't point DNS or a real domain at this test.
- Add these as **Production only** environment settings. Mark secrets sensitive. Do not prefix any value with NEXT_PUBLIC_ or VITE_. Do not give production secrets to previews or untrusted branches. No .env file, pasted SQL or committed database configuration is needed.

| Name | What to enter privately |
| --- | --- |
| DB_HOST | Hosted database DNS hostname only, no protocol or port |
| DB_PORT | Port shown by Connect, often 4000 on TiDB or 3306 on MySQL |
| DB_NAME | autoline_demo |
| DB_USER | Full non-root application username |
| DB_PASSWORD | Application user's private password |
| AUTOLINE_DEMO_KEY | Strong random gate value from logins.txt, at least 20 characters |
| AUTOLINE_ENABLED | Set to 1 only once the database and demo users are ready |
| AUTOLINE_PUBLIC_FORMS | Set to 1 to test sign-up, contact and careers behind the gate with synthetic details. Omit or set to 0 to block public submissions. |

After changing settings, **redeploy**. Dynamic pages return 503 when disabled, missing required settings, or running outside Production. Vercel protection can also require your Vercel login. The additional browser sign-in uses username **demo** and the gate value. Then use the separate Autoline account for your role. Keep the gate active for the entire demo. Vercel static assets are public: only reviewed CSS, JS and workshop marketing images are emitted there. The gate is not a substitute for Autoline's account permissions.

## 4. Verify before the presentation

Use four browser profiles with fictitious records. Never enter real personal information, bank details, CVs, payment credentials or identifiable photos.

1. Open the HTTPS root, sign in, refresh, sign out, check browser Back cannot restore a private view. Check roles cannot open one another's dashboards. Check the site still works after a cold start. The URLs have no local subfolder.
2. Customer: add a test car with a small synthetic image, then book an open slot at the test workshop. Administrator: confirm, check in and assign the mechanic. Mechanic: open that job, propose an estimate and upload test evidence. Customer: review the estimate before work.
3. Inventory: create a category, supplier and test part, stock it, issue it to the job and verify the stock movement. Complete the job. Check simulated payment, invoice PDF, history, audit log and administration reports. Verify the vehicle photo still loads and a different customer cannot retrieve it. Check registration and contact only if enabled.
4. Check that /.env, /includes/auth.php, /config/database.php, /scripts/create_admin.php and /deploy/vercel/schema.sql are unavailable. Confirm HTTPS, private no-store responses and no PHP code served as text. Check the assets, CSS and query strings (including ?page=vehicles). A blank dashboard or 503 is a failed test, not a working deployment.

## Operating notes

- Vercel does not provide a first-party PHP runtime. A Build Output API v3 Node function runs a pinned third-party Amazon Linux PHP 8.4 CGI binary. A fixed manifest excludes installers, direct partials, local config, dumps and user content. Dynamic routing, executable permissions, binary compatibility, upstream package updates and verified remote TLS must be checked on Vercel. Review the binary's source, security updates, redistribution terms and lockfile before use. Rebuild after changing the runtime. Do not enable public production use based on a local smoke test.
- Each request starts PHP separately. Sessions expire after 30 minutes of inactivity and live in SQL, not /tmp. Vehicle images are stored as private database objects, not project files. Existing photo references without a corresponding hosted image do not transfer. Other database-backed uploads keep their existing access checks. Use small test images. Hosted limits: 3 MiB per photo, existing 2 MiB forms stay smaller, 4 MiB per whole request or response, including combined uploads. The gateway has a 25-second worker timeout. The admin backup page is replaced with instructions to export privately using the database console, not a server dump command. Never publish a backup.
- Local Laragon still uses the original config, URLs, sessions and storage. The hosted builder only changes the generated copy. When changing pages, review runtime.txt, photos.py and the direct routes. PHP paths that are only included by a controller must not be routable.
- Disable by setting AUTOLINE_ENABLED to 0 and redeploying. Protect or remove earlier deployments as well. For immediate shutdown revoke the application DB user, revoke access to the project and remove the deployment. Rotate the gate and account passwords if shared. Dispose of the isolated database and private setup files after assessment. No automated migration, account creation, hosting change or deletion occurs by opening the PR.
- Monitor free usage. Do not enable paid overages. Keep a local Laragon copy ready for the demonstration. Vercel Hobby is for personal, non-commercial use. This package is not a production security audit.

## Reproduce checks on disposable Linux x64

Use a clean checkout, Node 22, npm and Python 3.10+. The build refuses to overwrite a previous .vercel/output directory. The smoke test opens only an ephemeral loopback listener and copies the bundle to a temporary folder. It uses the packaged PHP interpreter, an isolated SQLite fixture, synthetic accounts and a test-only CSRF view. It never uses your provider credentials. These checks are not a MySQL import test or end-to-end user acceptance testing.

~~~sh
npm ci --prefix deploy/vercel --ignore-scripts --no-audit --no-fund
python3 deploy/vercel/build.py
node deploy/vercel/smoke.cjs
~~~

References: [Vercel runtimes](https://vercel.com/docs/functions/runtimes), [Build Output API](https://vercel.com/docs/build-output-api/primitives), [function limits](https://vercel.com/docs/functions/limitations), [Hobby](https://vercel.com/docs/plans/hobby), [TiDB Cloud Starter quota](https://docs.pingcap.com/tidbcloud/serverless-faqs/), [TLS connections](https://docs.pingcap.com/tidbcloud/secure-connections-to-serverless-clusters/).
