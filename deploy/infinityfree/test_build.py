"""Offline release checks. Run with python deploy/infinityfree/test_build.py."""
from pathlib import Path
import shutil
import subprocess
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

import build


class ReleaseTest(unittest.TestCase):
    def setUp(self):
        folder = TemporaryDirectory()
        self.addCleanup(folder.cleanup)
        self.temp = Path(folder.name)
        self.site = self.temp / "htdocs"
        build.build(self.site)

    def read(self, name):
        return (self.site / name).read_text(encoding="utf-8")

    def test_clean_build(self):
        files = {p.relative_to(self.site).as_posix() for p in self.site.rglob("*") if p.is_file()}
        expected = set((build.HERE / "runtime.txt").read_text().splitlines())
        expected.update({"admin/backup.php", "team.php", ".htaccess", "config/database.php"})
        expected.update(folder + "/.htaccess" for folder in build.PRIVATE)
        self.assertSetEqual(files, expected)
        for name in files:
            if name.endswith((".php", ".css", ".js")):
                self.assertNotIn(build.BASE, self.read(name), name)
            self.assertNotIn(name, {"config/hosting.php", ".env", "team_photo.php"})
            self.assertFalse(name.startswith(("scripts/", "database/", "deploy/", ".git")))
            self.assertFalse(name.endswith((".sql", ".sql.gz", ".log", ".zip")))
            if name.startswith("uploads/"):
                self.assertTrue(name.endswith("/.htaccess"))
        for folder in build.PRIVATE:
            self.assertIn("[F,L]", self.read(folder + "/.htaccess"))
        self.assertNotIn("team_photo.php", files)
        self.assertNotIn("mysqldump", self.read("admin/backup.php"))
        self.assertNotIn("employee_photos", self.read("team.php"))
        self.assertNotIn(".env", self.read("config/database.php"))
        self.assertIn("https://autoline.rf.gd", self.read(".htaccess"))

    def test_cookie_and_guards(self):
        auth = self.read("includes/auth.php").replace(" ", "")
        for item in ["'path'=>'/'", "'secure'=>true", "'httponly'=>true", "'samesite'=>'Lax'"]:
            self.assertIn(item, auth)
        for part in build.PARTIALS:
            self.assertIn(build.GUARD, self.read(part)[:250])
        for endpoint in ["auth/register.php", "careers.php", "contact.php"]:
            self.assertIn("!AUTOLINE_PUBLIC_FORMS", self.read(endpoint)[:400])
        for page in self.site.rglob("*.php"):
            if page.parent.name == "config":
                continue
            code = page.read_text(encoding="utf-8")[:250]
            self.assertTrue("config/database.php" in code or build.GUARD in code, page.name)
        # Source paths must still support Laragon under /autoline.
        self.assertIn(build.BASE, (build.ROOT / "includes/auth.php").read_text(encoding="utf-8"))

    def test_no_overwrite(self):
        prior = self.temp / "existing"
        prior.mkdir()
        sentinel = prior / "keep"
        sentinel.write_bytes(b"unchanged")
        with patch.object(build, "OUT", prior), patch.object(build.sys, "argv", ["build.py"]):
            with self.assertRaises(SystemExit):
                build.main()
        self.assertEqual(sentinel.read_bytes(), b"unchanged")

    def test_no_local_files(self):
        checkout = self.temp / "copy"
        for path in (build.HERE / "runtime.txt").read_text().splitlines():
            target = checkout / path
            target.parent.mkdir(parents=True, exist_ok=True)
            shutil.copyfile(build.ROOT / path, target)
        for path in [".env", "config/hosting.php", "config/database.php", "admin/backup.php",
                     "uploads/vehicles/probe.jpg", "admin/debug.php", "scripts/seed.php",
                     "database/export.sql", "assets/js/local.js", "includes/temp.php"]:
            target = checkout / path
            target.parent.mkdir(parents=True, exist_ok=True)
            target.write_bytes(b"PRIVATE_FIXTURE")
        other = self.temp / "other"
        with patch.object(build, "ROOT", checkout):
            build.build(other)
        for p in other.rglob("*"):
            if p.is_file():
                self.assertNotIn(b"PRIVATE_FIXTURE", p.read_bytes(), p.name)

    @unittest.skipUnless(shutil.which("php"), "PHP CLI unavailable")
    def test_php_syntax(self):
        for page in self.site.rglob("*.php"):
            subprocess.run(["php", "-l", str(page)], check=True, stdout=subprocess.DEVNULL)


if __name__ == "__main__":
    unittest.main()
