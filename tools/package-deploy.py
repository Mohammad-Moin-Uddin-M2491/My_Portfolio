"""Build the application release without reading private runtime directories."""
from hashlib import sha256
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

root = Path(__file__).resolve().parents[1]
target = root / "dist" / "portfolio-deploy.zip"
target.parent.mkdir(exist_ok=True)
files = [
    ".htaccess", "index.php", "style.css", "script.js", "robots.txt", "sitemap.xml",
    "owner/index.php", "owner/owner.css", "owner/content-fields.php", "owner/project-media.php",
    "lib/.htaccess", "lib/site.php", "lib/auth.php", "lib/layout.php", "lib/projects.php",
    "content/.htaccess", "content/default.json", "storage/.htaccess", "assets/uploads/.htaccess",
]
# Retain previously shipped media paths that may be referenced by a saved profile.
assets = [
    "about-pic.png", "arrow.png", "checkmark.png", "education.png", "email.png",
    "experience.png", "favicon.svg", "github.png", "linkedin.png", "portfolio-cover.webp",
    "portfolio-release.webp", "profile-pic-2.png", "profile-pic.png", "project-2.png",
    "project-3.png", "resume-example.pdf", "Mohammad_Moin_Uddin_Moin_Professional_CV.pdf",
]
files.extend("assets/" + name for name in assets)
resources = {"index.php": ["style.css", "script.js"], "owner/index.php": ["owner/owner.css"]}
with ZipFile(target, "w", ZIP_DEFLATED) as archive:
    for name in files:
        payload = (root / name).read_bytes()
        for asset in resources.get(name, []):
            path = Path(asset)
            content = (root / asset).read_bytes()
            version = sha256(content).hexdigest()[:16]
            public_name = path.with_name(f"{path.stem}.{version}{path.suffix}").as_posix()
            archive.writestr(public_name, content)
            placeholder = f"site_resource('{asset}')".encode()
            if payload.count(placeholder) != 1:
                raise ValueError(f"Missing or ambiguous asset reference in {name}: {asset}")
            payload = payload.replace(placeholder, repr(public_name).encode())
        archive.writestr(name, payload)
    print(f"Created {target} with {len(archive.namelist())} files.")
