"""Print a redacted diagnosis from a failed lftp upload."""
from pathlib import Path
import re
import sys

log = Path(sys.argv[1]).read_text(errors="replace")
lines = log.splitlines()
print(f"::error::FTP client exited with an error after {len(lines)} output lines.")
names = sorted(
    (path.relative_to("dist/site").as_posix() for path in Path("dist/site").rglob("*") if path.is_file()),
    key=len, reverse=True,
)
last_name = next((name for line in reversed(lines) for name in names if name in line), "unspecified")
print(f"::error::Last release file mentioned by FTP: {last_name}")
for index, line in enumerate(lines):
    if not re.search(r"\b[45]\d\d\b|access failed|permission denied|failed", line, re.I):
        continue
    code = re.search(r"\b[45]\d\d\b", line)
    reason = next((word for word in (
        "permission denied", "file exists", "login incorrect", "no space",
        "quota", "timed out", "certificate", "access failed", "not found"
    ) if word in line.lower()), "FTP failure")
    window = " ".join(lines[max(0, index - 2):index + 1])
    paths = re.findall(r"dist/site/[a-zA-Z0-9_./-]+", window)
    target = paths[-1] if paths else "connection or release directory"
    print(f"::error::FTP {code[0] if code else 'client error'} / {reason} / {target}")
