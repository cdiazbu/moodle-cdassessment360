#!/usr/bin/env bash
# Run a second, headed Chrome session on the active Behat test site.
set -euo pipefail
export LANG=C.UTF-8
export GTK_MODULES=gail:atk-bridge
export NO_AT_BRIDGE=0
work=$(mktemp -d)
export CD360_ORCA_LOG="$work/orca.log"
gsettings set org.gnome.desktop.interface toolkit-accessibility true
openbox >"$work/window-manager" 2>&1 &
pulseaudio --start --exit-idle-time=-1
speech-dispatcher -d
orca --enable=speech --disable=braille --debug --debug-file="$CD360_ORCA_LOG" >"$work/startup" 2>&1 &
reader=$!
trap 'kill "$reader" 2>/dev/null || true' EXIT
for attempt in $(seq 1 80); do
    if grep -Fq 'Starting Atspi main event loop' "$CD360_ORCA_LOG" 2>/dev/null; then break; fi
    if ! kill -0 "$reader" 2>/dev/null; then cat "$work/startup"; exit 1; fi
    sleep 0.25
done
if ! /usr/bin/python3 "$(dirname "$0")/reader.py" "$1"; then
    cat "$work/startup"
    grep -Ei 'ORCA:|SPEECH:|SPEECH OUTPUT|exception|error' "$CD360_ORCA_LOG" | tail -25
    exit 1
fi
