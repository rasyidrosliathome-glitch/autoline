"""Build only reviewed application pages, assets and PHP dependencies."""
import json
import shutil
import subprocess
from photos import persist
import os
from pathlib import Path
import re
import sys
from tempfile import TemporaryDirectory

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
OUT = ROOT / ".vercel" / "output"
BASE = "/autoline/"
GUARD = "if (!defined('AUTOLINE_HOSTED')) { http_response_code(404); exit; }\n"
# These are included from an authenticated controller, not standalone pages.
PARTIALS = {
    "admin/management.php", "admin/services_panel.php", "customer/garage_maintenance.php",
    "customer/service_book.php", "mechanic/overview_v3.php",
}
EXCLUDE = {"config/database.php", "admin/backup.php",
           "admin/truck_photo.php"}
BACKUP = """<?php
require_once __DIR__ . '/../includes/phase5.php';
require_role('admin');
header('Content-Type: text/plain; charset=utf-8');
exit('For hosted backups use your database provider export tools. No backup was created.');
"""


def adapt(path, body):
    body = persist(path, body.replace(BASE, "/"))
    if not path.endswith(".php"):
        return body
    # Remove contact details, including suggestions in form fields. Static assets are public.
    if path in {'contact.php', 'careers.php','includes/footer.php'}:
        body = re.sub(r'[a-zA-Z0-9._+-]+@[A-Za-z0-9.-]+[.]\w+', 'hello@example.invalid', body)
        body = re.sub(r'(?<!\d)(?:\+?60|0)1[0-9][ -]?[0-9]{7,9}(?!\d)', '0000000000', body)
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
    # Application logs must not contain SQL exception text or request parameters.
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
        # Use secure, root-scoped cookies on the hosted domain.
        body, count = re.subn(r"(['\x22]secure['\x22]\s*=>)[^,]+,", r"\1true,", body)
        if count != 1 or not re.search(r"""['"]path['"]\s*=>\s*['"]/['"]""", body):
            raise ValueError("Review cookie settings in includes/auth.php")
        prefix += "session_name('__Host-AUTOLINESESSID');\nsession_set_save_handler(new HostedSessions(), true);\n"
    return body[:opening.end()] + prefix + body[opening.end():]


def build(out):
    def put(path, data):
        target = out / path
        target.parent.mkdir(parents=True, exist_ok=True)
        limit = (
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
    put("admin/backup.php", adapt("admin/backup.php", BACKUP).encode())
    put("config/database.php", (HERE / "bootstrap.php").read_bytes())
    put("config/storage.php", (HERE / "storage.php").read_bytes())
    # Abort rather than leave a release with broken static require paths.
    for source in out.rglob("*.php"):
        for suffix in re.findall(r"""__DIR__\s*\.\s*['"](/[\w./-]+\.php)['"]""",
                                 source.read_text(encoding="utf-8")):
            if not (source.parent / suffix[1:]).is_file():
                raise ValueError(f"Missing dependency {suffix} in {source.name}")



def main():
    if os.path.lexists(OUT) or OUT.parent.is_symlink():
        sys.exit('Move previous .vercel/output first. Nothing overwritten.')
    native = HERE / 'node_modules' / next(iter(json.loads((HERE/'package.json').read_text())['dependencies'])) / 'native'
    if not (native/'php/php-cgi').is_file():
        sys.exit('Run npm ci --prefix deploy/vercel --ignore-scripts first.')
    OUT.parent.mkdir(exist_ok=True)
    with TemporaryDirectory(dir=OUT.parent) as stage:
        output = Path(stage) / 'output'
        fn = output / 'functions' / 'autoline-runtime.func'
        app = fn / 'app'
        build(app)
        (output / 'static').mkdir()
        (app / 'assets').rename(output / 'static/assets')
        pages = {"/"+p.relative_to(app).as_posix():p.relative_to(app).as_posix()
                 for p in sorted(app.rglob('*.php'))
                 if p.relative_to(app).parts[0] not in {'config','includes'}
                 and p.relative_to(app).as_posix() not in PARTIALS}
        pages['/'] = 'index.php'
        for folder in ('admin','customer','inventory','mechanic'):
            assert '/'+folder+'/index.php' in pages
            pages['/'+folder+'/'] = folder+'/index.php'
        (fn / 'routes.json').write_text(json.dumps(pages, indent=2))
        shutil.copyfile(HERE / 'gateway.cjs', fn / 'gateway.cjs')
        shutil.copytree(native/'lib',fn/'lib')
        (fn/'php').mkdir()
        shutil.copy2(native/'php/php-cgi',fn/'php/php-cgi')
        (fn/'php/php-cgi').chmod(0o755)
        (fn/'modules').mkdir()
        for name in re.findall(r'^extension=(\w+)$',(HERE/'php.ini').read_text(),re.M):
            shutil.copyfile(native/f'php/modules/{name}.so', fn/f'modules/{name}.so')
        shutil.copyfile(HERE/'php.ini',fn/'php.ini')
        # Use a public CA bundle, not a database secret or a local Laragon config.
        with (fn/'ca.pem').open('wb') as ca:
            subprocess.run(['node','-e',r"process.stdout.write(require('node:tls').rootCertificates.join('\n'))"],stdout=ca,check=True)
        (fn/'.vc-config.json').write_text(json.dumps({
            'runtime':'nodejs22.x', 'handler':'gateway.cjs', 'launcherType':'Nodejs',
            'shouldAddHelpers':False, 'maxDuration':30
        }))
        (output/'config.json').write_text(json.dumps({
            'version':3, 'routes':[
                {'handle':'filesystem'},
                {'src':'^/.*$', 'dest':'/autoline-runtime'}
            ]
        }))
        if sum(p.stat().st_size for p in fn.rglob('*') if p.is_file()) > 225_000_000:
            raise ValueError('Check function size.')
        output.rename(OUT)
        print('Prepared Vercel Build Output API v3:', len(pages), 'route entries.')
        print('No local database, secrets, or uploaded records copied.')


if __name__ == '__main__':
    main()
