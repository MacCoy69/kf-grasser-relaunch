#!/bin/bash
# Schaltet grassercars.de frei: entfernt Vorschau-Passwort und noindex aus
# server/htaccess, setzt HSTS auf ein Jahr und laedt alles hoch.
# Zurueck: git checkout auf server/htaccess, dann server/hochladen.sh
# Nur testen, ohne etwas zu aendern: server/livegang.sh --probe
set -euo pipefail
cd "$(dirname "$0")/.."
NEU="$(mktemp)"
sed -e '/^# --- VORSCHAU START/,/^# --- VORSCHAU ENDE/d' \
    -e '/^  # Zum Livegang auf 31536000/d' \
    -e 's/max-age=86400"/max-age=31536000"/' server/htaccess > "$NEU"
if grep -qE 'AuthType|noindex|VORSCHAU|Require valid-user' "$NEU" || ! grep -q 'max-age=31536000' "$NEU" || ! grep -q 'RewriteEngine On' "$NEU"; then
  echo "Pruefung der neuen .htaccess fehlgeschlagen, nichts geaendert." >&2; exit 1
fi
if [ "${1:-}" = "--probe" ]; then diff server/htaccess "$NEU" || true; exit 0; fi
# Nicht freischalten, solange die Adresse auf der Website keine Mails annimmt
# (bewusst uebergehen: server/livegang.sh --ohne-postfach)
if ! ssh -i "$HOME/.ssh/grasser_allinkl" -o IdentitiesOnly=yes -o BatchMode=yes ssh-w022a15a@w022a15a.kasserver.com php83 < server/postfach-pruefen.php; then
  [ "${1:-}" = "--ohne-postfach" ] || { echo "Postfach fehlt, nichts geaendert." >&2; exit 1; }
fi
cat "$NEU" > server/htaccess
server/hochladen.sh
