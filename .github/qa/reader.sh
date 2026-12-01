#!/usr/bin/env bash
# Run a second, headed Chrome session on the active Behat test site.
set -euo pipefail
export LANG=C.UTF-8
export GTK_MODULES=gail:atk-bridge
export NO_AT_BRIDGE=0
work=$(mktemp -d)
export CD360_ORCA_LOG="$work/orca.log"
gsettings set org.gnome.desktop.interface toolkit-accessibility true
orca --replace --enable=speech --disable=braille --debug --debug-file="$CD360_ORCA_LOG" >"$work/startup" 2>&1 &
reader=$!
trap 'kill "$reader" 2>/dev/null || true' EXIT
/usr/bin/python3 "$(dirname "$0")/reader.py" "$1"
