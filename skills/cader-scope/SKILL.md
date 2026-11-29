---
name: cader-scope
description: Haalt de antwoorden van een Cader-vragenlijst op en maakt er het in/out-scopedocument scope.md van (Nu → MVP, Later → v2, Niet → buiten scope), plus per invuller een leesbaar antwoordbestand. Gebruik dit als Edwin /cader-scope start, of vraagt om de antwoorden uit Cader op te halen of de scope op te stellen in een projectmap.
---

# /cader-scope

Stap 6 van de Cader-werkwijze, in de **huidige projectmap** (bv. `D:\Projecten\Rooster`). Je haalt de antwoorden
uit Cader en maakt een **voorstel** voor de scope. Je beslist niets: de beslisser stelt de scope vast.

Referentie: [referentie/contract.md](referentie/contract.md) (formaat van de export) en
[referentie/voorbeeld-export.json](referentie/voorbeeld-export.json) (een echte export).

## Werkwijze

### 1. Welke vragenlijst?
Lees de vragenlijst-id uit `voortgang.md` (regel "Vragenlijst-id") of anders uit `vragenlijst.json` (`id`).
Vind je er geen, vraag Edwin om de id (hij staat in Cader op de projectpagina, kolom "Id (voor de skill)").

### 2. Antwoorden ophalen
Gebruik de **Bash-tool** (niet PowerShell: een PowerShell-redirect verminkt de tekens):

```bash
mkdir -p antwoorden
ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:export <id> --no-header" > antwoorden/<id>_alle.json
```

Controleer dat het bestand niet leeg is. Leeg = de id bestaat niet (meer) in Cader; meld dat aan Edwin en stop.
Lukt SSH niet, vraag Edwin dan om in Cader op de projectpagina **Download JSON** te klikken en het bestand als
`antwoorden/<id>_alle.json` in de projectmap te zetten.

### 3. Verwerken (rekenwerk)
Draai het script uit deze skill. Het telt, maakt het voorstel en schrijft de bestanden; reken dit niet zelf na.

```bash
php "$HOME/.claude/skills/cader-scope/scripts/verwerk.php" antwoorden/<id>_alle.json . <id>
```

Het schrijft:
- `antwoorden/<id>_<naam>.md` — per invuller een leesbaar overzicht (ook voor wie nog bezig is)
- `scope-concept.md` — tellingen en voorstel per optie, met `<!-- CLAUDE: ... -->`-plekken

Telregels van het script: alleen ingestuurde lijsten tellen; wie "Nee" koos bij de omschrijving telt niet mee
voor de opties; voorstel = meest gekozen, bij gelijkspel Later; ⚠ verdeeld = minder dan 2/3 eens.

### 4. Denkwerk: maak scope.md
- Bestaat `scope.md` al? Lees de status. Staat er `akkoord` of is de vaststelling ingevuld: **stop** en overschrijf
  niets; meld dat de scope al is vastgesteld. Anders: vraag of de oude versie mag worden vervangen en bewaar hem
  als `scope-<jjjj-mm-dd>.md`.
- Neem `scope-concept.md` over als `scope.md` en vervang elke `<!-- CLAUDE: ... -->` door inhoud volgens de
  aanwijzing in dat commentaar. Verwijder daarna `scope-concept.md`.
- **Samenvatting:** 3 tot 5 zinnen in gewone taal. Wat is de kern van de eerste versie, wat gaat naar later, wat
  valt erbuiten, wat moet besproken worden.
- **Om te bespreken:** alleen signaleren, niet beslissen. Let op:
  - iemand koos "Bijna" of "Nee" bij de omschrijving → noem de toelichting; bij "Nee" moet Edwin overwegen de
    zin aan te passen en opnieuw uit te zetten
  - kaderfeiten die botsen met het voorstel
  - een feature die vrijwel helemaal Nu is: is dat echt allemaal nodig om live te gaan? (MVP moet klein blijven;
    "Must = zonder dit gaan we niet live")
  - verdeelde opties
  - weinig respondenten: zeg dat het voorstel daardoor zwak onderbouwd is
- **Wat mensen toevoegden:** label inhoudelijke toevoegingen als **F-nn** (feit: hoe het nu werkt), **W-nn**
  (wens) of **A-nn** (advies consultant). Geef per wens aan of een bestaande optie hem al dekt, en zo niet, dat
  het een kandidaat is voor de beslisser. Voeg zelf geen wensen toe.
- Laat de tabellen en tellingen ongemoeid.

### 5. voortgang.md bijwerken
Zet in de statustabel:
- "Uitgezet in Cader" op `akkoord` als er ingestuurde lijsten zijn (met notitie "x van y ingestuurd")
- "scope.md" op `concept`, met de datum

Zet nooit iets op `akkoord` wat de beslisser moet vaststellen.

### 6. Afronden
Meld kort:
- hoeveel mensen hebben ingestuurd, wie nog bezig of niet begonnen is
- het voorstel in getallen (MVP / v2 / buiten scope / verdeeld)
- de 2 à 3 belangrijkste punten uit "Om te bespreken"
- de volgende stap: de beslisser leest `scope.md` en tekent af onder "Vaststelling door de beslisser"

Kun je opnieuw draaien als er meer antwoorden binnenkomen; de antwoordbestanden worden dan ververst.
