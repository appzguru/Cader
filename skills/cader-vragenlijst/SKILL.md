---
name: cader-vragenlijst
description: Maakt een Cader-scopevragenlijst (vragenlijst.json, schema scope-vragenlijst/1) uit één of twee zinnen over een app, in de huidige projectmap. Gebruik dit als Edwin /cader-vragenlijst start, of vraagt om een vragenlijst/scopevragenlijst voor Cader te maken voor een nieuwe app of een nieuwe versie daarvan.
---

# /cader-vragenlijst

Je maakt in de **huidige map** (één map per project, bv. `D:\Projecten\Rooster`) het bestand
`vragenlijst.json`. Edwin uploadt dat in Cader via **+ Nieuw project** op
https://cader.minisaas.nl/admin/projecten/nieuw. Cader maakt daarmee in één keer het project en de vragenlijst aan.

Het contract staat in [referentie/contract.md](referentie/contract.md). Een goed uitgewerkt voorbeeld (roosterapp,
45 opties) staat in [referentie/voorbeeld-vragenlijst.json](referentie/voorbeeld-vragenlijst.json). Lees beide
voordat je begint.

## Waar het om gaat

De vragenlijst stelt het **kader** vast: wat valt binnen en buiten de scope. Respondenten (opdrachtgever,
werkgroep, toekomstige gebruikers) kiezen per optie **Nu / Later / Niet**. Meerkeuze is bewust: een open intake
leverde ruis op en de consultant ging sturen. Jij bedenkt de opties; wat jij niet bedenkt, bestaat niet voor de
respondent. Wees dus volledig binnen het domein, maar zonder details.

## Werkwijze

### 1. Kijk wat er al is
- Staat er al een `vragenlijst.json` of `voortgang.md`? Lees ze. Bestaat er al een vragenlijst, vraag dan of
  Edwin een **nieuwe versie** wil. Een nieuwe versie krijgt altijd een nieuwe `id` (Cader weigert een bestaande
  id) en het oude bestand bewaar je als `vragenlijst-<oude id>.json`.

### 2. Vraag de zin
Vraag Edwin in één bericht:
1. **De app in één of twee zinnen.** Dit wordt `zin`, letterlijk zoals Edwin het zegt (alleen spelfouten
   herstellen). De consultant formuleert de zin, niet jij.
2. **Voor wie / welke organisatie** (optioneel), voor de projectnaam en de omschrijving.

Stel verder geen inhoudelijke vragen over wensen: die beantwoorden de respondenten. Je mag wél één
verduidelijkingsvraag stellen als de zin echt meerdere kanten op kan (bv. "is dit voor klanten of voor
medewerkers?").

### 3. Maak de vragenlijst
Schrijf `vragenlijst.json` in de huidige map, UTF-8, netjes ingesprongen (2 spaties).

**Vaste onderdelen**, neem deze letterlijk over:
- `"schema": "scope-vragenlijst/1"`
- `controle`: exact zoals in het voorbeeld (Ja → `door`; Bijna → `door_met_toelichting` "Wat zou je anders
  zeggen?"; Nee → `stop_met_toelichting` "Hoe zou jij de app omschrijven?").
- `keuzes`: `nu` "Nodig in de eerste versie", `later` "Wil ik wel, maar het kan wachten", `niet` "Hoort niet in
  deze app".
- `intro`: "We willen weten wat deze app moet kunnen. Er zijn geen goede of foute antwoorden. Jij denkt mee, de
  beslisser beslist."
- `slot`: `{"vraag": "Mis je iets?", "uitleg": "Iets wat er niet tussen stond, maar wat jij belangrijk vindt."}`

**`id`**: `<mapnaam-als-slug>-<jjjjmmdd>`, bv. `rooster-20261129`. Uniek in heel Cader; bij een tweede versie op
dezelfde dag `-2` erachter.

**`titel`**: kort en herkenbaar voor de respondent, bv. "Roosterapp voor de zorginstelling".

**`project`**: `naam` = hoe Edwin het project in zijn lijst wil zien (organisatie + app, bv. "Roosterapp De
Linde"); `omschrijving` = één of twee zinnen context voor Edwin zelf (voor wie, wat de aanleiding is). Geen
antwoorden of wensen.

**`kader`** — 5 tot 7 meerkeuzevragen over de organisatie, één antwoord per vraag, 3 tot 4 opties die samen
alles afdekken (eventueel een "Anders"). Kies wat de scope bepaalt voor dít domein. Vaste kandidaten:
- hoeveel mensen gaan het gebruiken / om hoeveel personen, klanten of objecten gaat het
- op hoeveel locaties
- wanneer (tijden, dagen, seizoenen)
- wie doet dit nu
- waarmee gebeurt het nu (papier, Excel, een ander programma)
- hoe vaak / hoe ver vooruit
Opties zijn bereiken of situaties, nooit oplossingen.

**`categorieen`** — 8 tot 10 categorieën met samen **ongeveer 45 opties** (4 tot 6 per categorie). Denk de hele
levensloop van het domein door: de kern, de randgevallen, wie welke rol heeft, communicatie, overzicht en
verantwoording, koppelingen met wat er al is (in gewone taal), en wat er bij uitzonderingen gebeurt.

**Id's**: kleine letters, cijfers en `-`. Kadervragen `k-<onderwerp>`, kaderopties `k-<onderwerp>-<n>`,
categorieën `c-<onderwerp>`, opties `o-<onderwerp>`. Alle id's uniek binnen de lijst.

### Regels voor elke optie
- **In de taal van de gebruiker**, als een zin die beschrijft wat iemand kan of wat er gebeurt:
  "Medewerkers ruilen onderling diensten via de app", niet "Ruilmodule".
- **Geen techniek of architectuur.** Nooit: app vs. website, database, API, cloud, multi-tenant, login-methode,
  framework, hosting, beveiligingstechniek. Dat beslist de consultant. Vraag naar het *wat*, niet het *hoe*:
  "Ouders zien de cijfers van hun kind" is goed; "Inloggen via DigiD" is een oplossing en hoort er niet in.
- **Geen details.** De toets: *verandert het antwoord wat binnen of buiten de scope valt?* Zo niet, dan is het een
  detail voor de userstoryfase. "Diensten hebben een kleur" is een detail; "Een overzicht van wie wanneer
  afwezig is" is kader.
- **Eén ding per optie.** Geen "en/of"-combinaties die iemand half zou willen.
- **Neutraal.** Geen opties die het antwoord voorzeggen ("Een handig overzicht..."), geen jargon, geen afkortingen
  die een buitenstaander niet kent.
- **Kort.** Maximaal ongeveer 15 woorden.
- Zowel voor de hand liggende opties (die iedereen op Nu zet) als opties die waarschijnlijk Niet worden: juist
  "Niet" geeft kader.

### 4. Laat Cader controleren
Valideer tegen de echte Cader-validatie op de server:

```bash
ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:valideer --stdin --no-header" < vragenlijst.json
```

Herstel elke fout en valideer opnieuw tot er "Geldig" staat. Lukt SSH niet, controleer dan zelf tegen
`referentie/contract.md` en meld dat de servercontrole niet kon. Controleer ook of de `id` nog vrij is:

```bash
ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:projecten --no-header"
```

### 5. Laat Edwin meekijken
Toon de vragenlijst **leesbaar** in de chat (geen JSON):
- de zin, projectnaam en id
- de kadervragen met hun opties
- per categorie de opties, genummerd (bv. 3.2), zodat Edwin kan zeggen "schrap 3.2, herformuleer 5.1"

Sluit af met de vraag of hij iets wil schrappen, toevoegen of herformuleren. Verwerk wijzigingen in het bestand,
valideer opnieuw (stap 4) en toon alleen wat veranderde. Herhaal tot Edwin tevreden is. Voeg nooit zelf wensen
toe "omdat het handig is" na zijn akkoord.

### 6. Werk voortgang.md bij
Maak of werk `voortgang.md` in de projectmap bij. De skill onthoudt zelf niets; de staat zit in de bestanden.
Gebruik dit sjabloon (laat bestaande regels en notities staan, werk alleen de vragenlijstregel en de
Cader-gegevens bij):

```markdown
# Voortgang — <projectnaam>

**De app in één zin:** <zin>

## Cader
- Vragenlijst-id: `<id>`
- Antwoorden ophalen: `ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:export <id> --no-header" > antwoorden.json`

## Status
Statussen: `niet gestart` · `concept` · `ter review` · `akkoord`. Alleen de stakeholder of beslisser zet iets op `akkoord`.

| Stap | Document | Status | Datum | Notitie |
|------|----------|--------|-------|---------|
| 1 | vragenlijst.json | concept | <jjjj-mm-dd> | <aantal> kadervragen, <aantal> categorieën, <aantal> opties |
| 2 | Uitgezet in Cader (uitnodigingen) | niet gestart | | |
| 3 | scope.md (in/out-scope) | niet gestart | | |
| 4 | userstories.md | niet gestart | | |
| 5 | MoSCoW | niet gestart | | |
| 6 | requirements.md | niet gestart | | |
| 7 | features.md, processes.md, pages.md, stylebible.md | niet gestart | | |
| 8 | Mockup | niet gestart | | |
| 9 | Klantakkoord op mockup | niet gestart | | |
| 10 | Bouwen | niet gestart | | |
```

Zet de vragenlijst op `concept`. Op `ter review` pas als Edwin zegt dat hij hem gaat uitzetten.

### 7. Afronden
Sluit kort af met:
- het pad van `vragenlijst.json` en de id
- de volgende stap, afhankelijk van of er al een project in Cader is:
  - **Eerste vragenlijst**, of de vorige id staat niet meer in Cader (`cader:projecten`): uploaden via
    **+ Nieuw project** op https://cader.minisaas.nl/admin/projecten/nieuw
  - **Nieuwe versie** terwijl de vorige id nog in Cader staat: in Cader het bestaande project openen en daar
    **+ Vragenlijst toevoegen** gebruiken, anders ontstaat er een tweede project
- daarna: namen invullen en de links versturen
