"""Confirm every release file is present on FTP with the expected bytes."""
import hashlib
import os
from pathlib import Path
import subprocess
import sys
import tempfile

root = Path("dist/site")
files = sorted(path.relative_to(root).as_posix() for path in root.rglob("*") if path.is_file())
with tempfile.TemporaryDirectory() as directory:
    target = Path(directory)
    for name in files:
        (target / name).parent.mkdir(parents=True, exist_ok=True)
    commands = [
        "set cmd:fail-exit no", "set ftp:ssl-force yes",
        "set ftp:ssl-protect-data yes", "set ssl:verify-certificate yes",
        "set net:max-retries 2", f'cd "{os.environ["FTP_DIRECTORY"].rstrip("/")}"',
    ]
    commands.extend(f'get "{name}" -o "{(target / name).as_posix()}"' for name in files)
    commands.append("bye")
    subprocess.run(
        ["lftp", "--env-password", "-u", os.environ["FTP_USERNAME"], "ftp://ftpupload.net"],
        input="\n".join(commands) + "\n", text=True, stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL, timeout=420,
    )
    mismatches = [
        name for name in files
        if not (target / name).is_file()
        or hashlib.sha256((target / name).read_bytes()).digest()
        != hashlib.sha256((root / name).read_bytes()).digest()
    ]
    if mismatches:
        sys.exit("::error::Release verification failed for " + ", ".join(mismatches))
    print(f"Verified all {len(files)} release files through encrypted FTP.")
