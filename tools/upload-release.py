"""Deploy a packaged release with lftp, preserving server-only files."""
import os
from pathlib import Path
import re
import subprocess
import sys
import tempfile


def transfer(directory, commands):
    script = [
        "set cmd:fail-exit yes", "set ftp:ssl-force yes", "set ftp:ssl-protect-data yes",
        "set ssl:verify-certificate yes", "set net:max-retries 3", f'cd "{directory}"',
        *commands, "bye",
    ]
    result = subprocess.run(
        ["lftp", "--env-password", "-u", os.environ["FTP_USERNAME"], "ftp://ftpupload.net"],
        input="\n".join(script) + "\n", text=True, stdout=subprocess.PIPE,
        stderr=subprocess.STDOUT, errors="replace",
    )
    if result.returncode:
        # Only emit our own path markers and numeric reply codes to public logs.
        markers = re.findall(r"^Writing ([a-zA-Z0-9_./-]+)$", result.stdout, re.MULTILINE)
        codes = re.findall(r"\b([45]\d\d)\b", result.stdout)
        target = markers[-1] if markers else "connection or release directory"
        sys.exit(f"::error::FTP {codes[-1] if codes else 'client error'} at {target}")


def deploy(root, directory):
    if directory.rstrip("/") not in {"/htdocs", "/moin-uddin.freedev.app/htdocs"}:
        sys.exit("Invalid portfolio FTP directory")
    files = sorted(p.relative_to(root).as_posix() for p in root.rglob("*") if p.is_file())
    if "index.php" not in files or "owner/index.php" not in files:
        sys.exit("Release is missing its entry pages")
    for name in files:
        if not re.fullmatch(r"[a-zA-Z0-9_./-]+", name):
            sys.exit("Unexpected release filename")
        if name.startswith(("storage/", "assets/uploads/")) and name not in {
            "storage/.htaccess", "assets/uploads/.htaccess",
        }:
            sys.exit("Release overlaps owner-managed data")

    with tempfile.TemporaryDirectory() as temp:
        previous = Path(temp)
        reads = []
        for name in files:
            local = previous / name
            local.parent.mkdir(parents=True, exist_ok=True)
            # A missing or unreadable release file still needs to be uploaded.
            reads.append(f'get "{name}" -o "{local.as_posix()}" || echo unavailable')
        transfer(directory, reads)
        changed = [name for name in files if not (previous / name).is_file()
                   or (previous / name).read_bytes() != (root / name).read_bytes()]
        changed.sort(key=lambda name: (name == "index.php", name == "owner/index.php"))
        print(f"{len(files) - len(changed)} release files match. Uploading {len(changed)}.", flush=True)
        if not changed:
            return
        parents = sorted({Path(name).parent.as_posix() for name in changed} - {"."})
        commands = [f'mkdir -p "{parent}"' for parent in parents]
        for name in changed:
            commands.extend([f"echo Writing {name}", f'put "{(root / name).as_posix()}" -o "{name}"'])
        transfer(directory, commands)


if __name__ == "__main__":
    deploy(Path("dist/site").resolve(), os.environ["FTP_DIRECTORY"])
