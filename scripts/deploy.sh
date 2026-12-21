#!/usr/bin/env bash
# Deploys a WordPress theme to its hosting over SSH.
#
# Copy it to the root of the theme repository, next to deploy.conf (see
# templates/deploy/deploy.conf.example). The IP, port, user and key live only in
# ~/.ssh/config. Only committed files are deployed (HEAD), and only theme files.
#
# Usage:
#   ./deploy.sh              show what changed, ask, deploy and purge LiteSpeed
#   ./deploy.sh --dry-run    only show what would change
#   ./deploy.sh -y           deploy without asking
#   ./deploy.sh --rollback   restore the theme from the latest server backup
#
# Needs bash 4.4+, git, ssh and tar here (Git Bash on Windows works), and bash,
# tar and the PHP command line on the server. WP-CLI is optional.
set -euo pipefail

DRY_RUN=0 ASSUME_YES=0 ROLLBACK=0
for arg in "$@"; do
  case "$arg" in
    --dry-run)  DRY_RUN=1 ;;
    -y|--yes)   ASSUME_YES=1 ;;
    --rollback) ROLLBACK=1 ;;
    -h|--help)  sed -n '2,15p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    *) echo "Unknown option: $arg (use --help)" >&2; exit 1 ;;
  esac
done

# ── Settings ──────────────────────────────────────────────────────────────
cd "$(dirname "${BASH_SOURCE[0]}")"
cd "$(git rev-parse --show-toplevel)"
[ -f deploy.conf ] || { echo "deploy.conf is missing. Copy templates/deploy/deploy.conf.example from the skill as deploy.conf and fill it in." >&2; exit 1; }
INCLUDE=('*.php' '*.css' 'screenshot.png' 'assets/' 'inc/')
BACKUP_DIR="deploy-backups"
KEEP_BACKUPS=5
CHECK_PATHS=('/')
# shellcheck source=/dev/null
. ./deploy.conf
: "${DEPLOY_HOST:?set it in deploy.conf}" "${SITE_DIR:?set it in deploy.conf}" "${THEME_DIR:?set it in deploy.conf}" "${SITE_URL:?set it in deploy.conf}"
HOST="$DEPLOY_HOST"
SITE_URL="${SITE_URL%/}"

confirm() {
  [ "$ASSUME_YES" = 1 ] && return 0
  read -r -p "$1 [y/N] " answer
  [[ "$answer" =~ ^[yY]$ ]]
}

# Runs a bash script on the server with the deploy settings as environment
# variables. Extra arguments become the script's "$@".
remote() {
  local script=$1 args="" a
  shift
  for a in "$@"; do args+=" $(printf %q "$a")"; done
  ssh "$HOST" "SITE_DIR=$(printf %q "$SITE_DIR") THEME_DIR=$(printf %q "$THEME_DIR") BACKUP_DIR=$(printf %q "$BACKUP_DIR") KEEP_BACKUPS=$KEEP_BACKUPS bash -c $(printf %q "$script") deploy$args"
}

# Asks for the key passphrase once: loads the key in an ssh-agent that lives only
# while this script runs. If a running agent already has keys, uses that one.
load_key() {
  ssh-add -l >/dev/null 2>&1 && return 0
  local key
  key=$(ssh -G "$HOST" 2>/dev/null | awk '$1 == "identityfile" { print $2; exit }') || return 0
  key="${key/#\~/$HOME}"
  [ -f "$key" ] || return 0
  eval "$(ssh-agent -s)" >/dev/null || return 0
  trap 'ssh-agent -k >/dev/null 2>&1' EXIT
  ssh-add -q "$key" || echo "WARNING: the key could not be loaded; ssh will ask for the passphrase on every connection." >&2
}

PURGE_SNIPPET='
if command -v wp >/dev/null 2>&1 && wp --path="$SITE_DIR" litespeed-purge all >/dev/null 2>&1; then
  echo "LiteSpeed cache purged."
else
  echo "WARNING: the LiteSpeed cache could not be purged. Purge the cache from wp-admin."
fi'

# Copies the files of $STAGE to the live theme so that no request finds half a
# theme: first the new files, then the changed ones in inc/ and assets/, then
# functions.php (it loads inc/) and last the templates (they use functions.php).
# Some hostings have no /dev/fd, so the remote scripts can't use <(...): file lists
# go through temporary files in $WORK, deleted on exit.
INSTALL_SNIPPET='
WORK=$(mktemp -d "$HOME/.deploy-stage.XXXXXX")
trap "rm -rf \"$WORK\"" EXIT
STAGE="$WORK/theme"
mkdir "$STAGE"
install_stage() {
  local f pass
  (cd "$STAGE" && find . -type f -print0) > "$WORK/files"
  for pass in new parts functions rest; do
    while IFS= read -r -d "" f; do
      f=${f#./}
      case "$pass" in
        new)       [ -e "$THEME_DIR/$f" ] && continue ;;
        parts)     case "$f" in inc/*|assets/*) ;; *) continue ;; esac ;;
        functions) [ "$f" = functions.php ] || continue ;;
        rest)      case "$f" in inc/*|assets/*|functions.php) continue ;; esac ;;
      esac
      mkdir -p "$(dirname "$THEME_DIR/$f")"
      # Copy next to the target and rename: PHP never reads a half-written file.
      cp "$STAGE/$f" "$THEME_DIR/$f.deploy-tmp"
      mv -f "$THEME_DIR/$f.deploy-tmp" "$THEME_DIR/$f"
    done < "$WORK/files"
  done
}
'

# Opens the main pages, skipping the caches, to see that the site still works.
check_site() {
  command -v curl >/dev/null 2>&1 || { echo "WARNING: curl is missing; check the site by hand."; return 0; }
  local p code failed=0
  echo "Checking the site..."
  for p in "${CHECK_PATHS[@]}"; do
    code=$(curl -s -o /dev/null -m 30 -w '%{http_code}' "$SITE_URL$p?deploy=$(date +%s)") || true
    echo "  $code  $p"
    [ "$code" = 200 ] || failed=1
  done
  [ "$failed" = 0 ]
}

# ── Rollback ──────────────────────────────────────────────────────────────
if [ "$ROLLBACK" = 1 ]; then
  confirm "Restore the theme from the latest server backup?" || { echo "Cancelled."; exit 0; }
  load_key
  remote '
set -euo pipefail
'"$INSTALL_SNIPPET"'
latest=$(ls -1t "$BACKUP_DIR"/*.tar.gz 2>/dev/null | head -n 1 || true)
[ -n "$latest" ] || { echo "There are no backups in ~/$BACKUP_DIR."; exit 1; }
tar -xzf "$latest" -C "$STAGE"
install_stage
# Files that deploy added: with the old functions.php they could fail.
added="${latest%.tar.gz}.added"
if [ -f "$added" ]; then
  while IFS= read -r f; do
    [ -n "$f" ] && [ ! -e "$STAGE/$f" ] && rm -f -- "$THEME_DIR/$f"
  done < "$added"
fi
echo "Theme restored from $latest."
'"$PURGE_SNIPPET"
  check_site || { echo "ERROR: some page does not answer correctly. Check the site." >&2; exit 1; }
  exit 0
fi

# ── What would be deployed ────────────────────────────────────────────────
# Changed files (Windows line endings alone don't count) and new ones.
dirty=$(
  git diff HEAD --ignore-space-at-eol --numstat -- "${INCLUDE[@]}" 2>/dev/null | cut -f3
  git ls-files --others --exclude-standard -- "${INCLUDE[@]}"
)
if [ -n "$dirty" ]; then
  echo "There are uncommitted changes in theme files (only the last commit is deployed):"
  echo "$dirty" | sed 's/^/  /'
  [ "$DRY_RUN" = 1 ] || { echo "Commit or discard those changes and run the script again."; exit 1; }
  echo
fi

mapfile -t FILES < <(git ls-files -- "${INCLUDE[@]}" | sort -u)
[ "${#FILES[@]}" -gt 0 ] || { echo "No theme files found." >&2; exit 1; }

load_key
echo "Comparing with the server ($HOST)..."
set +e
server_state=$(remote '
cd "$THEME_DIR" 2>/dev/null || exit 3
echo "##MD5"
md5sum -- "$@" 2>/dev/null
echo "##FILES"
find . -type f ! -path "./.*" | sed "s|^\./||"
exit 0
' "${FILES[@]}" 2>&1)
status=$?
set -e
case $status in
  0) ;;
  3) echo "The theme folder does not exist on the server: ~/$THEME_DIR" >&2; exit 1 ;;
  *) echo "Could not connect to '$HOST':" >&2; echo "$server_state" >&2; exit 1 ;;
esac

declare -A SERVER_MD5 ON_SERVER
section=""
while IFS= read -r line; do
  case "$line" in
    '##MD5') section=md5 ;;
    '##FILES') section=files ;;
    *)
      # md5sum prints "<32 hex> <space or *><path>".
      if [ "$section" = md5 ]; then SERVER_MD5["${line:34}"]="${line:0:32}"
      elif [ "$section" = files ] && [ -n "$line" ]; then ON_SERVER["$line"]=1
      fi ;;
  esac
done <<< "$server_state"

CHANGED=() NEW=()
for f in "${FILES[@]}"; do
  local_md5=$(git show "HEAD:$f" | md5sum | cut -d' ' -f1)
  if [ -z "${SERVER_MD5[$f]:-}" ]; then NEW+=("$f")
  elif [ "${SERVER_MD5[$f]}" != "$local_md5" ]; then CHANGED+=("$f")
  fi
done

EXTRA=()
declare -A IN_REPO
for f in "${FILES[@]}"; do IN_REPO["$f"]=1; done
for f in "${!ON_SERVER[@]}"; do [ -n "${IN_REPO[$f]:-}" ] || EXTRA+=("$f"); done

echo
echo "Commit: $(git log -1 --format='%h %s')"
[ ${#CHANGED[@]} -gt 0 ] && printf '  changed  %s\n' "${CHANGED[@]}"
[ ${#NEW[@]} -gt 0 ]     && printf '  new      %s\n' "${NEW[@]}"
if [ ${#EXTRA[@]} -gt 0 ]; then
  echo "On the server but not in the repository (they are not deleted):"
  printf '  %s\n' "${EXTRA[@]}" | sort
fi

UPLOAD=("${CHANGED[@]}" "${NEW[@]}")
if [ ${#UPLOAD[@]} -eq 0 ]; then
  echo "The server is already up to date."
  exit 0
fi
[ "$DRY_RUN" = 1 ] && { echo; echo "(--dry-run: nothing was uploaded)"; exit 0; }

echo
confirm "Deploy ${#UPLOAD[@]} file(s)?" || { echo "Cancelled."; exit 0; }

# ── Deploy ────────────────────────────────────────────────────────────────
# core.autocrlf=false: upload the files exactly as stored in git (LF), not
# with Windows line endings.
git -c core.autocrlf=false archive --format=tar HEAD -- "${UPLOAD[@]}" | remote '
set -euo pipefail
'"$INSTALL_SNIPPET"'
tar -xf - -C "$STAGE"

# 1. PHP syntax check with the server PHP, before touching the live theme:
#    a parse error in functions.php would take the whole site down.
fail=0
find "$STAGE" -name "*.php" -print0 > "$WORK/php"
while IFS= read -r -d "" f; do
  if ! out=$(php -l "$f" 2>&1); then
    echo "${out//$STAGE\//}"
    fail=1
  fi
done < "$WORK/php"
if [ $fail = 1 ]; then
  echo "ERROR: there are PHP syntax errors. Nothing was changed in the live theme."
  exit 1
fi

# 2. Backup of the current theme (only the last $KEEP_BACKUPS are kept).
mkdir -p "$BACKUP_DIR"
backup="$BACKUP_DIR/$(basename "$THEME_DIR")-$(date +%Y%m%d-%H%M%S).tar.gz"
tar -czf "$backup" -C "$THEME_DIR" .
# List of the files this deploy adds, so --rollback can remove them.
(cd "$STAGE" && find . -type f | sed "s|^\./||") | while IFS= read -r f; do
  [ -e "$THEME_DIR/$f" ] || printf "%s\n" "$f"
done > "${backup%.tar.gz}.added"
ls -1t "$BACKUP_DIR"/*.tar.gz | tail -n +$((KEEP_BACKUPS + 1)) | while IFS= read -r old; do
  rm -f -- "$old" "${old%.tar.gz}.added"
done
echo "Backup: ~/$backup"

# 3. Install.
install_stage
echo "Files uploaded."
'"$PURGE_SNIPPET"

if ! check_site; then
  echo "ERROR: some page does not answer correctly. To go back to the previous version: ./deploy.sh --rollback" >&2
  exit 1
fi
echo "Deployment finished."
echo "If you still see the previous version, purge the CDN cache in the hosting panel."
