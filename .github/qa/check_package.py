"""Verify the ZIP against the tracked runtime tree before installing it."""
import subprocess
import sys
import zipfile

archive, repo = sys.argv[1:]
tracked = subprocess.check_output(["git", "-C", repo, "ls-files"], text=True).splitlines()
runtime = {"backup", "classes", "db", "pix", "lang", "templates", "tests"}
extra = {"styles.css", "README.md", "LICENSE", "docs/THIRD_PARTY.md", "docs/PILOTO.md"}
expected = {p for p in tracked if ("/" not in p and p.endswith(".php"))
            or p.split("/")[0] in runtime or p in extra}
with zipfile.ZipFile(archive) as package:
    files = [entry.filename for entry in package.infolist() if not entry.is_dir()]
    if package.testzip() or len(files) != len(set(files)) or set(files) != {"cdassessment360/" + p for p in expected}:
        raise ValueError("Invalid archive or unexpected package manifest")
    for path in expected:
        # Use the Git blob, independently of platform checkout line endings.
        blob = subprocess.check_output(["git", "-C", repo, "show", "HEAD:" + path])
        if package.read("cdassessment360/" + path) != blob:
            raise ValueError("Packaged content differs at " + path)
print(f"Verified {len(expected)} packaged files including GPL and third-party credits.")
