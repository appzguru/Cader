#!/usr/bin/env bash
# Installeert de Cader-skills in ~/.claude/skills, met het contract en het voorbeeld als referentie.
# De bron blijft hier in de repo; draai dit opnieuw na elke wijziging aan een skill of aan docs/contract.md.
#
#   bash skills/installeer.sh
set -euo pipefail
cd "$(dirname "$0")/.."
DOEL="$HOME/.claude/skills"

for map in skills/cader-*/; do
    naam=$(basename "$map")
    rm -rf "$DOEL/$naam"
    mkdir -p "$DOEL/$naam/referentie"
    cp -r "$map". "$DOEL/$naam/"
    cp docs/contract.md docs/voorbeeld-vragenlijst.json "$DOEL/$naam/referentie/"
    # voorbeeld-export.json bevat echte antwoorden en staat niet in git; meenemen als hij er lokaal is
    [ -f docs/voorbeeld-export.json ] && cp docs/voorbeeld-export.json "$DOEL/$naam/referentie/"
    echo "✓ /$naam → $DOEL/$naam"
done
