#!/bin/bash
# Laedt Website und Fahrzeugmodul zu All-Inkl. hoch.
# Auf dem Server gepflegt und deshalb nie ueberschrieben: config.php, daten/,
# fahrzeuge/ und sitemap.xml. Die Seiten erzeugt der Server danach selbst neu.
set -euo pipefail
cd "$(dirname "$0")/.."
ZIEL="ssh-w022a15a@w022a15a.kasserver.com"
BASIS="/www/htdocs/w022a15a"
SSH="ssh -i $HOME/.ssh/grasser_allinkl -o IdentitiesOnly=yes -o BatchMode=yes"

# Schutz und Regeln zuerst, dann die Inhalte
rsync -tz -e "$SSH" server/htaccess "$ZIEL:$BASIS/grassercars.de/.htaccess"
rsync -rltz --delete -e "$SSH" \
  --exclude '.DS_Store' --exclude 'img/neu-2026-11/' --exclude '18-11-26/' \
  --exclude '*.md' --exclude '*.tmp' --exclude '_headers' --exclude '_redirects' \
  --exclude '/.htaccess' --exclude '/.well-known/' --exclude '/.user.ini' \
  --exclude '/fahrzeuge/' --exclude '/sitemap.xml' \
  relaunch/ "$ZIEL:$BASIS/grassercars.de/"
rsync -rltz --delete -e "$SSH" \
  --exclude '.DS_Store' --exclude '/config.php' --exclude '/daten/' \
  --exclude '/werkzeuge/' --exclude '/startbestand/' --exclude '/beispieldaten/' \
  --exclude '/.htaccess' \
  fahrzeugmodul/ "$ZIEL:$BASIS/fahrzeugmodul/"
# Das rsync von macOS kennt kein --chmod, deshalb Rechte auf dem Server setzen
$SSH "$ZIEL" "cd $BASIS && find grassercars.de -type d -exec chmod 755 {} + && find grassercars.de -type f -exec chmod 644 {} + && find fahrzeugmodul -path fahrzeugmodul/daten -prune -o -type f ! -name config.php -exec chmod 644 {} +"
$SSH "$ZIEL" "printf 'Require all denied\n' > $BASIS/fahrzeugmodul/.htaccess; php83 $BASIS/fahrzeugmodul/abgleich.php --nur-seiten"
