"""Upload release files individually while retaining remote-only data."""
import os
from pathlib import Path
import re
import subprocess
import sys

directory = os.environ["FTP_DIRECTORY"].rstrip("/")
if directory not in {"/htdocs", "/moin-uddin.freedev.app/htdocs"}:
    sys.exit("Invalid release directory")
root = Path("dist/site")
files = sorted(path.relative_to(root).as_posix() for path in root.rglob("*") if path.is_file())
files = [name for name in files if name not in {"storage/.htaccess", "assets/uploads/.htaccess"}]
files.sort(key=lambda name: (name == "index.php", name == "owner/index.php"))
commands = [
    "set cmd:fail-exit yes", "set ftp:ssl-force yes", "set ftp:ssl-protect-data yes",
    "set ssl:verify-certificate yes", "set net:max-retries 3", f'cd "{directory}"',
]
for name in files:
    if not re.fullmatch(r"[a-zA-Z0-9_./-]+", name):
        sys.exit("Unexpected release filename")
    commands.extend([f"echo Writing {name}", f'put "{(root / name).as_posix()}" -o "{name}"'])
commands.append("bye")
result = subprocess.run(
    ["lftp", "--env-password", "-u", os.environ["FTP_USERNAME"], "ftp://ftpupload.net"],
    input="\n".join(commands) + "\n", text=True, stdout=subprocess.PIPE,
    stderr=subprocess.STDOUT, errors="replace",
)
if result.returncode:
    written = re.findall(r"Writing ([a-zA-Z0-9_./-]+)", result.stdout)
    target = written[-1] if written else "connection or release directory"
    reply = re.findall(r"\b[45]\d\d\b", result.stdout)
    sys.exit(f"::error::FTP {reply[-1] if reply else 'client error'} while writing {target}")
print(f"Uploaded {len(files)} release files successfully.")
