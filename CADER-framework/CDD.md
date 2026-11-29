# CDD

**Cader-Driven Development.**
Het framework aan de bouwkant. Stakeholders krijgen er nooit mee te maken.

---

## In één zin
CDD is de werkwijze van de consultant en zijn agents in VS Code: het maakt de vragenlijst voor Cader, verwerkt de uitkomst, en werkt het vastgestelde kader stap voor stap uit tot een gebouwde app.

## Plaats in het geheel
```
CDD (consultant)       CADEREN in CADER (mensen)        CDD (consultant + agents)
zin → vragenlijst  →   invullen → kader → vaststellen  →  userstories → ... → bouwen
```
CDD staat aan beide kanten van caderen: het levert de input en verwerkt de output.

## Het gereedschap
- **Een skill in Claude Code** die de stappen kent en uitvoert
- **`voortgang.md`** in elke projectmap. De skill onthoudt zelf niets: de staat zit in de bestanden.
  - Status per document: `niet gestart` / `concept` / `ter review` / `akkoord`
  - Het project-ID uit Cader, zodat de skill weet welke antwoorden bij deze map horen
  - Regel: de skill leest `voortgang.md` bij de start, begint nooit aan een stap als de vorige niet op `akkoord` staat, en werkt het bij na elke stap
  - Alleen de stakeholder of beslisser zet iets op `akkoord`, nooit de agent
- **Het contract met Cader:** `scope-vragenlijst/1` en `scope-antwoorden/1` (zie onder)

## De stappen

### Deel 1: voor en na het caderen
| Stap | Wat | Uitkomst |
|------|-----|----------|
| 1 | Nieuwe map, openen in VS Code | Projectmap |
| 2 | Skill starten; de skill vraagt de consultant om de app in één zin en maakt `voortgang.md` aan | Zin, `voortgang.md` |
| 3 | Skill genereert de vragenlijst uit de zin; consultant controleert (de skill toont een voorbeeldweergave) | `vragenlijst.json` |
| 4 | Consultant zet de vragenlijst uit in Cader en noteert het project-ID in `voortgang.md` | (caderen) |
| 5 | Skill haalt de antwoorden op | Antwoorden |
| 6 | Skill maakt het in/out-scopedocument; beslisser stelt vast in het caderen | `scope.md` |

### Deel 2: van kader naar app
| Stap | Wat | Uitkomst |
|------|-----|----------|
| 7 | **Personas en userstories.** Personas uit drie vragen: wie gebruikt, wie beheert, wie is betrokken. Meerdere stories per persona, elk proces is een story. Als / Wil ik / Zodat, met acceptatiecriteria. Randvoorwaarden apart. Elke MVP-optie uit het kader landt in een story. | `userstories.md` |
| 8 | **Prioriteit (MoSCoW).** De beslisser beoordeelt de stories. Must = "zonder dit gaan we niet live". *Dit is een caderen-moment: input en besluit liggen bij de beslisser.* | Prioriteiten, MVP-grens |
| 9 | **Requirements.** Functioneel en technisch apart. Elke requirement verwijst naar een story of randvoorwaarde; zonder herkomst is het een aanname. | `requirements.md` |
| 10 | **Features, processen, pagina's, stijl** | `features.md`, `processes.md`, `pages.md`, `stylebible.md` |
| 11 | **Mockup** in Claude Design op basis van stap 9 en 10 | Werkende mockup |
| 12 | **Klantakkoord** op de mockup. Geen bouwprompt vóór akkoord. | Akkoord |
| 13 | **Bouwen** in Claude Code, code laten reviewen door een agent | De app |

## Regels voor de vragenlijst (stap 3)
- **Controle** helemaal vooraan: "Klopt deze omschrijving van de app?" Ja / Bijna / Nee
- **Kaderfeiten:** meerkeuze over de organisatie (aantallen, locaties, tijden, huidige werkwijze)
- **Scope:** 8 tot 10 categorieën, ongeveer 45 opties, per optie Nu / Later / Niet
- **Slot:** optioneel "Mis je iets?"
- In de taal van de gebruiker ("Medewerkers ruilen onderling diensten via de app", niet "ruilmodule")
- Geen techniek of architectuur, geen details

## Het contract met Cader

### `vragenlijst.json` (schema `scope-vragenlijst/1`)
- `id`, `titel`, `zin`
- `controle`: vraag, keuzes Ja / Bijna / Nee met gevolg (`door`, `door_met_toelichting`, `stop_met_toelichting`)
- `keuzes`: Nu / Later / Niet, met uitleg
- `kader[]`: `id`, `vraag`, `opties[]` (`id`, `tekst`), één keuze
- `categorieen[]`: `id`, `titel`, `opties[]` (`id`, `tekst`)
- `slot`: optionele open vraag

### antwoorden (schema `scope-antwoorden/1`)
- `vragenlijst` (id), `respondent`, `ingevuld` (tijdstip)
- `controle`: keuze + toelichting
- `kader`: kader-id → gekozen optie-id
- `scope`: optie-id → `nu` / `later` / `niet`
- `overig`: tekst

Leg dit contract eerst vast. Dan kunnen de skill en Cader los van elkaar gebouwd en getest worden.

## Antwoorden ophalen (stap 5)
- **Voorkeur:** rechtstreeks uit MySQL via de `mysql`-CLI
  - inloggegevens in een optiebestand buiten de projectmap
  - een databasegebruiker met alleen `SELECT`; schrijven alleen met een aparte gebruiker op een testdatabase
  - schrijfacties altijd eerst tonen
- **Eerst checken:** staat de hosting verbindingen van buitenaf naar MySQL toe (eventueel via SSH-tunnel)?
- **Alternatief:** een export-URL of knop in Cader die per project de antwoorden als JSON levert. Schoner, omdat de skill dan alleen het contract kent en niet de databasestructuur.

## Labels bij uitwerking
Waar CDD tekst van mensen verwerkt (bijvoorbeeld "Mis je iets?" of toelichtingen), houdt het drie soorten uit elkaar:
- **Feit (F-nn):** hoe het nu werkt
- **Wens (W-nn):** wat de klant of zijn mensen willen
- **Advies consultant (A-nn):** een voorstel van de consultant zelf, pas mee te nemen als de klant het herkent

## Parkeerlijst
- Sjablonen voor `requirements.md` en de stappen daarna (alleen `userstories.md` bestaat)
- Schatten: T-shirtmaten per story, twee rondes MoSCoW (eerst op waarde, dan met schatting na `features.md`); Musts samen maximaal ongeveer 60% van de inspanning
- Hoe de input voor de userstories wordt opgehaald: gesprek, of vragenlijsten per persona via Cader
- Een hook die afdwingt dat er niet zonder `akkoord` naar de volgende stap gegaan wordt

## Verwante bestaande methodes
- **Spec-driven development** (Kiro, GitHub Spec Kit): dezelfde gedachte van documenten in volgorde met menselijke goedkeuring per fase. CDD deel 2 lijkt daarop; het verschil is dat CDD begint bij een door de klant vastgesteld kader.
- **Joint Application Design / Participatory Design:** gebruikers betrekken voor adoptie. Caderen doet dat asynchroon en lichter.
- **MoSCoW** komt uit DSDM.

## Verhouding tot de andere twee
- **Caderen** is waar de mensen meedenken en beslissen. CDD levert daar de vragenlijst voor en verwerkt de uitkomst.
- **Cader** is de tool waarin het caderen gebeurt. CDD praat ermee via het contract.

*Eerdere werknaam: ADD (Adoption-Driven Development). Vervangen door CDD.*
