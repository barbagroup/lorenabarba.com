#!/usr/bin/env bash
# Build the uploadable theme zip from the repo (the single source of truth).
# Produces ./dist/barba-2026.zip, ready for Appearance → Themes → Add New → Upload.
#
# Usage:   ./build.sh
#
# The .git folder is a sibling of barba-2026/, not inside it, so it is never
# included. We still exclude macOS .DS_Store files for tidiness.

set -euo pipefail
cd "$(dirname "$0")"

mkdir -p dist
rm -f dist/barba-2026.zip

zip -rq dist/barba-2026.zip barba-2026 -x "*.DS_Store"

echo "Built dist/barba-2026.zip"
unzip -l dist/barba-2026.zip | tail -1
