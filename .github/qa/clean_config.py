"""Use an independent prefix and dataroot on the disposable CI installation."""
import pathlib
import re
import sys

config, data = map(pathlib.Path, sys.argv[1:])
source = config.read_text()
data.mkdir()
for name, value in [("prefix", "a11_"), ("dataroot", str(data))]:
    source, count = re.subn(r"(?m)^(\s*\$CFG->" + name + r"\s*=)[^;]+;", r"\g<1> '" + value + "';", source)
    if count != 1:
        raise ValueError("Unexpected CI configuration for " + name)
config.write_text(source)
