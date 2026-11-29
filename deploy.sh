#!/usr/bin/env bash
# Cader uitrollen naar https://cader.minisaas.nl
#
#   bash deploy.sh
#
# 1. weigert als er niet-gecommitte wijzigingen zijn (live = altijd een commit)
# 2. pusht naar GitHub
# 3. pakt HEAD uit op de server via SSH (git archive | tar), verwijdert bestanden
#    die sinds de vorige uitrol uit git zijn gehaald
# 4. draait de databasemigraties en leegt de cache
#
# De .env op de server wordt nooit aangeraakt.
set -euo pipefail
cd "$(dirname "$0")"

HOST=cader
DOEL='domains/minisaas.nl/public_html/cader'

if [ -n "$(git status --porcelain)" ]; then
    echo "Er zijn niet-gecommitte wijzigingen. Commit eerst:"
    git status --short
    exit 1
fi

SHA=$(git rev-parse HEAD)
echo "→ push naar GitHub"
git push -q origin HEAD

OUD=$(ssh "$HOST" "cat $DOEL/.uitgerold 2>/dev/null || true" 2>/dev/null | tr -d '[:space:]')

echo "→ bestanden uploaden ($(git rev-parse --short HEAD))"
git archive --format=tar HEAD | ssh "$HOST" "mkdir -p $DOEL && tar -xf - -C $DOEL" 2>/dev/null

if [ -n "$OUD" ] && [ "$OUD" != "$SHA" ] && git cat-file -e "$OUD^{commit}" 2>/dev/null; then
    WEG=$(git diff --name-only --diff-filter=D "$OUD" HEAD)
    if [ -n "$WEG" ]; then
        echo "→ verwijderen: $(echo "$WEG" | wc -l) bestand(en)"
        printf '%s\n' "$WEG" | ssh "$HOST" "cd $DOEL && xargs -r -d '\n' rm -f --" 2>/dev/null
    fi
fi

echo "→ migraties"
ssh "$HOST" "cd $DOEL && php spark migrate --all --no-header && php spark cache:clear --no-header >/dev/null && echo $SHA > .uitgerold" 2>/dev/null

echo "✓ Live: https://cader.minisaas.nl ($(git log -1 --format='%h %s'))"
