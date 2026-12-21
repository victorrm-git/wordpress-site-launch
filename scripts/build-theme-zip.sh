#!/usr/bin/env bash
# Packages a WordPress theme into a zip ready for "Upload Theme".
# Usage: scripts/build-theme-zip.sh <theme-repo-folder> <theme-slug> [output.zip]
# - Includes only files tracked by git (no node_modules, working screenshots or .env).
# - Leaves out what the site does not need: docs, scripts and repository settings.
# - The folder inside the zip is called <theme-slug>, like the installed theme, so that
#   WordPress offers "Replace current with uploaded" and keeps the settings.
set -euo pipefail
repo="${1:?theme repository folder}"
slug="${2:?theme slug (name of the installed folder)}"
version="$(grep -m1 -i '^Version:' "$repo/style.css" | awk '{print $2}' | tr -d '\r')"
out="${3:-$PWD/${slug}-${version}.zip}"
case "$out" in /*) ;; *) out="$PWD/$out" ;; esac
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/$slug"
git -C "$repo" ls-files | grep -vE '(^|/)\.git|\.(md|sh)$|^deploy\.conf' | while read -r f; do
  mkdir -p "$tmp/$slug/$(dirname "$f")"
  cp "$repo/$f" "$tmp/$slug/$f"
done
rm -f "$out" # zip would add to an existing file and keep deleted files in it
(cd "$tmp" && zip -qr "$out" "$slug")
echo "Zip created: $out (version $version)"
