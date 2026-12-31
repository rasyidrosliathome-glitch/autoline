"""Build a clean htdocs from a fresh GitHub checkout with Python 3.10+."""
import os
from pathlib import Path
import re
import sys
from tempfile import TemporaryDirectory

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
OUT = ROOT / "dist" / "infinityfree"
BASE = "/autoline/"
GUARD = "if (!defined('AUTOLINE_HOSTED')) { http_response_code(404); exit; }\n"
# These are included from an authenticated controller, not standalone pages.
PARTIALS = {
    "admin/management.php", "admin/services_panel.php", "customer/garage_maintenance.php",
    "customer/service_book.php", "mechanic/overview_v3.php",
}
EXCLUDE = {"config/database.php", "admin/backup.php", "team.php", "team_photo.php",
           "admin/truck_photo.php"}
PRIVATE = ("config", "includes", "uploads", "uploads/vehicles")
NOTICE = """<?php
$pageTitle = 'Our Team | Autoline';
$activePage = 'team';
require __DIR__ . '/includes/header.php';
?>
<section class="section">
<h1>Our team</h1>
<p>Staff names and photographs are private in this demonstration.</p>
<a href="/services.php">Explore our services</a>
</section>
<?php require __DIR__ . '/includes/footer.php';"""
BACKUP = """<?php
require_once __DIR__ . '/../includes/phase5.php';
require_role('admin');
header('Content-Type: text/plain; charset=utf-8');
exit('For hosted backups use Export in your hosting panel phpMyAdmin. No backup was created.');
"""


def adapt(path, body):
    body = body.replace(BASE, "/")
    if not path.endswith(".php"):
        return body
    # Keep strict_types first. Some fragments (notably the footer) start in HTML.
    if path == "includes/footer.php" and not body.startswith("<?php"):
        return "<?php " + GUARD + "?>" + body
    opening = re.match(r"<\?php\s+(?:declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*)?", body)
    if not opening:
        raise ValueError("Review PHP opening tag: " + path)
    if path.startswith("includes/") or path in PARTIALS:
        prefix = GUARD
    else:
        relative = "../" if "/" in path else ""
        prefix = f"require_once __DIR__ . '/{relative}config/database.php';\n"
    # Shared host logs must not contain SQL exception text or request parameters.
    body = re.sub(r"error_log\([^;]*?->getMessage\(\)\);",
                  "error_log('Autoline: operation failed.');", body)
    if "error_log(" in body and re.search(r"error_log\([^;]*getMessage", body):
        raise ValueError("Review application logging: " + path)
    if path in {"auth/register.php", "careers.php", "contact.php"}:
        # Public demos must opt in separately to collect new information.
        prefix += ("if ($_SERVER['REQUEST_METHOD'] === 'POST' && !AUTOLINE_PUBLIC_FORMS) {\n"
                   "    http_response_code(403); exit('Public submissions are disabled for this demonstration.');\n"
                   "}\n")
        if body.count("<form ") != 1 or body.count("</form>") != 1:
            raise ValueError("Review anonymous form in " + path)
        body = body.replace("<form ", (
            '<?php if (!AUTOLINE_PUBLIC_FORMS): ?>'
            '<p role="status">Public submissions are disabled for this demonstration.</p>'
            '<?php else: ?><form '
        )).replace("</form>", "</form><?php endif; ?>")
    if path == "includes/auth.php":
        # All hosted requests reaching this point are HTTPS-only.
        body, count = re.subn(r"(['\x22]secure['\x22]\s*=>)[^,]+,", r"\1true,", body)
        if count != 1 or not re.search(r"""['"]path['"]\s*=>\s*['"]/['"]""", body):
            raise ValueError("Review cookie settings in includes/auth.php")
        prefix += "session_name('AUTOLINESESSID');\n"
    return body[:opening.end()] + prefix + body[opening.end():]


def build(out):
    def put(path, data):
        target = out / path
        target.parent.mkdir(parents=True, exist_ok=True)
        limit = 10_000 if target.name == ".htaccess" else (
            1_000_000 if target.suffix in {".php", ".js", ".html"} else 10_000_000)
        if len(data) >= limit:
            raise ValueError("Hosting file size limit: " + path)
        target.write_bytes(data)

    files = (HERE / "runtime.txt").read_text(encoding="utf-8").splitlines()
    required = {"index.php", "includes/auth.php", "auth/login.php", *PARTIALS}
    if not required <= set(files) or len(set(files)) != len(files):
        raise ValueError("Missing or duplicate manifest entries")
    references = set()
    for path in files:
        if not re.fullmatch(r"(?:(?:admin|customer|inventory|mechanic|includes|auth)/)?"
                            r"[\w-]+\.php|assets/(?:css/[\w-]+\.css|js/[\w-]+\.js"
                            r"|images/(?:public|workshop)/[\w-]+\.(?:png|webp))", path, re.ASCII):
            raise ValueError("Unexpected runtime file: " + path)
        if path in EXCLUDE:
            raise ValueError("Forbidden file in manifest: " + path)
        source = ROOT / path
        if source.resolve() != source or not source.is_file():
            raise ValueError("Use a clean GitHub checkout. Missing/linked file: " + path)
        data = source.read_bytes()
        if not data:
            raise ValueError("Empty runtime file: " + path)
        if source.suffix in {".php", ".css", ".js"}:
            body = adapt(path, data.decode("utf-8-sig"))
            if BASE in body or re.search(r"(?i)https?://(?:localhost|127\.0\.0\.1|autoline\.test)\b", body):
                raise ValueError("Local URL left in " + path)
            references.update(re.findall(r"/(assets/[\w./-]+)", body))
            data = body.encode("utf-8")
        put(path, data)
    if references - set(files):
        raise ValueError("Missing assets: " + ", ".join(sorted(references - set(files))))
    for path, body in {"team.php": NOTICE, "admin/backup.php": BACKUP}.items():
        put(path, adapt(path, body).encode())
    put("config/database.php", (HERE / "bootstrap.php").read_bytes())
    put(".htaccess", (HERE / "host.htaccess").read_bytes())
    for directory in PRIVATE:
        put(directory + "/.htaccess", b"RewriteEngine On\nRewriteRule ^ - [F,L]\n")
    # Abort rather than leave a release with broken static require paths.
    for source in out.rglob("*.php"):
        for suffix in re.findall(r"""__DIR__\s*\.\s*['"](/[\w./-]+\.php)['"]""",
                                 source.read_text(encoding="utf-8")):
            if suffix == "/hosting.php" and source == out / "config/database.php":
                continue
            if not (source.parent / suffix[1:]).is_file():
                raise ValueError(f"Missing dependency {suffix} in {source.name}")


def main():
    if len(sys.argv) != 1:
        sys.exit("No arguments. Do not pass credentials to the builder.")
    if os.path.lexists(OUT) or OUT.parent.is_symlink():
        sys.exit("Move the previous dist/infinityfree folder first. Nothing overwritten.")
    OUT.parent.mkdir(exist_ok=True)
    with TemporaryDirectory(dir=OUT.parent) as folder:
        htdocs = Path(folder) / "htdocs"
        build(htdocs)
        OUT.mkdir()
        htdocs.rename(OUT / "htdocs")
    print("Ready: dist/infinityfree/htdocs. No database, credentials or user uploads included.")


if __name__ == "__main__":
    main()
