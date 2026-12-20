#!/usr/bin/env bash
# Empaqueta un tema de WordPress en un zip listo para "Subir tema".
# Uso: scripts/build-theme-zip.sh <carpeta-del-repo-del-tema> <slug-del-tema> [salida.zip]
# - Incluye solo archivos seguidos por git (nada de node_modules, capturas de trabajo ni .env).
# - La carpeta dentro del zip se llama <slug-del-tema>, igual que el tema instalado,
#   para que WordPress ofrezca "Reemplazar el actual por el subido" y conserve los ajustes.
set -euo pipefail
repo="${1:?carpeta del repo del tema}"
slug="${2:?slug del tema (nombre de la carpeta instalada)}"
version="$(grep -m1 -i '^Version:' "$repo/style.css" | awk '{print $2}')"
out="${3:-$PWD/${slug}-${version}.zip}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
mkdir -p "$tmp/$slug"
git -C "$repo" ls-files | grep -v -e '^README.md$' -e '^\.gitignore$' -e '^\.github/' | while read -r f; do
  mkdir -p "$tmp/$slug/$(dirname "$f")"
  cp "$repo/$f" "$tmp/$slug/$f"
done
(cd "$tmp" && zip -qr "$out" "$slug")
echo "Zip creado: $out (versión $version)"
