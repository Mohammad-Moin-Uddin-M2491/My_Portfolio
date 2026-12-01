"""Create a clean archive whose contents go directly into a PHP host's web root."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
target = root / "dist" / "portfolio-deploy.zip"
target.parent.mkdir(exist_ok=True)

files = [
    ".htaccess", "index.php", "style.css", "script.js",
    "owner/index.php", "owner/owner.css", "owner/content-fields.php", "owner/project-media.php",
    "lib/.htaccess", "lib/site.php", "lib/auth.php", "lib/layout.php",
    "content/.htaccess", "content/project-art.php", "content/default.json",
    "storage/.htaccess",
    "assets/uploads/.htaccess",
]
files += [str(path.relative_to(root)).replace("\\", "/") for path in (root / "assets").rglob("*") if path.is_file() and "uploads" not in path.parts and path.name != "portfolio-cover.png"]

with ZipFile(target, "w", ZIP_DEFLATED) as archive:
    for name in files:
        archive.write(root / name, name)

print(f"Created {target} with {len(files)} files.")
print("Owner credentials and saved content are intentionally excluded. Upload them separately from storage/ if needed.")
