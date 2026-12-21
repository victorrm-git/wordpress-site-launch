#!/usr/bin/env bash
# Comprueba en una web publicada la preparación para agentes de IA (fase 9).
# Uso: scripts/check-agents.sh https://midominio.com
# - Solo lee: no envía formularios ni cambia nada.
# - Pide el Markdown con un parámetro único en la URL: si la caché está mal configurada,
#   el fallo se ve aquí y no deja la portada real convertida en Markdown.
set -uo pipefail
site="${1:?URL del sitio, por ejemplo https://midominio.com}"
site="${site%/}"
probe="$site/?agentes=$(date +%s)$RANDOM"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
fails=0

ok()   { echo "OK     $1"; }
fail() { echo "FALLO  $1"; fails=$((fails + 1)); }
# get <url> [opciones de curl]: guarda cuerpo y cabeceras; deja el código HTTP en $code y el tipo en $type.
get() {
  local url="$1"; shift
  : > "$tmp/body"
  read -r code type < <(curl -sSL --max-time 30 -o "$tmp/body" -w '%{http_code} %{content_type}\n' "$@" "$url")
}
has() { grep -qiE -- "$1" "$tmp/body"; }

get "$site/robots.txt"
if [ "$code" = 200 ] && has '^Content-Signal:'; then ok "robots.txt con Content-Signal"
else fail "robots.txt sin Content-Signal (¿hay un robots.txt físico?)"; fi

get "$site/llms.txt"
if [ "$code" = 200 ] && head -1 "$tmp/body" | grep -q '^# ' && has '^## ' && has '/mcp\)'; then ok "llms.txt generado por el tema"
else fail "llms.txt no es el del tema (¿queda un llms.txt físico en public_html?)"; fi

get "$probe" -H 'Accept: text/html'
if [ "$code" = 200 ] && has '"@id": ?"[^"]*#organization"'; then ok "JSON-LD con Organization en la portada"
else fail "la portada no tiene el nodo Organization"; fi

# La portada ya puede estar en caché como HTML: aquí se ve si la regla de .htaccess la salta.
get "$probe" -H 'Accept: text/markdown'
case "$code $type" in
  "200 text/markdown"*) ok "Markdown con Accept: text/markdown" ;;
  *) fail "Accept: text/markdown devuelve $code $type (¿falta el bloque de .htaccess?)" ;;
esac

# Y al revés: después de pedir Markdown, un visitante debe seguir viendo HTML.
get "$probe" -H 'Accept: text/html'
case "$code $type" in
  "200 text/html"*) ok "la web sigue en HTML después de pedir Markdown" ;;
  *) fail "EL MARKDOWN SE HA GUARDADO EN LA CACHÉ ($type): no pidas Markdown a la portada, corrígelo y purga" ;;
esac

# El mismo ciclo en una URL que nadie ha visitado todavía, empezando por el Markdown.
get "${probe}b" -H 'Accept: text/markdown'
get "${probe}b" -H 'Accept: text/html'
case "$code $type" in
  "200 text/html"*) ok "una página sin caché previa tampoco guarda el Markdown" ;;
  *) fail "una página sin caché previa guarda el Markdown ($code $type): corrígelo y purga" ;;
esac

get "${probe}c&format=md"
case "$code $type" in
  "200 text/markdown"*) ok "Markdown con ?format=md" ;;
  *) fail "?format=md devuelve $code $type" ;;
esac

for path in /mcp/server-card /.well-known/mcp/server-card.json; do
  get "$site$path"
  if [ "$code" = 200 ] && has '"streamable-http"'; then ok "Server Card en $path"
  else fail "Server Card en $path devuelve $code"; fi
done

mcp() { get "$site/mcp" -X POST -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' "$@"; }
mcp -d '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25","capabilities":{},"clientInfo":{"name":"check","version":"1"}}}'
if [ "$code" = 200 ] && has '"protocolVersion"'; then ok "MCP: initialize (clientes anteriores a 2026-07-28)"
else fail "MCP: initialize devuelve $code"; fi

mcp -d '{"jsonrpc":"2.0","id":2,"method":"tools/list"}'
if [ "$code" = 200 ] && has '"inputSchema"'; then ok "MCP: tools/list"
else fail "MCP: tools/list devuelve $code"; fi

mcp -H 'MCP-Protocol-Version: 2026-07-28' -H 'Mcp-Method: server/discover' \
  -d '{"jsonrpc":"2.0","id":3,"method":"server/discover","params":{"_meta":{"io.modelcontextprotocol/protocolVersion":"2026-07-28","io.modelcontextprotocol/clientCapabilities":{}}}}'
if [ "$code" = 200 ] && has '"supportedVersions"'; then ok "MCP: server/discover (protocolo 2026-07-28)"
else fail "MCP: server/discover no responde (HTTP $code): los clientes que solo hablan 2026-07-28 no podrán conectar"; fi

echo
if [ "$fails" -eq 0 ]; then echo "Todo correcto en $site"; else echo "$fails comprobaciones fallidas en $site"; exit 1; fi
