# Overdracht: app-definitiemethode en scope-tool

Uit de sparsessie van 28 en 29 november 2026. Bedoeld als startpunt in VS Code, zodat het gesprek daar verder kan zonder opnieuw te beginnen.

---

## 1. Waar dit over gaat

Er zijn twee dingen, die los van elkaar staan:

1. **De methode**: Edwins vaste werkwijze om van een idee tot een gebouwde app te komen. Die wordt een **skill** in Claude Code.
2. **De tool**: een webapp die de stappen ondersteunt waarin de opdrachtgever en de gebruikers meedoen (vragenlijsten invullen, later meer). De skill maakt de inhoud, de tool verzamelt de antwoorden.

**Positionering van de tool:** niet voor developers (dat is DevOps), maar voor de mensen voor wie gebouwd wordt.
In één zin: *een app waarin opdrachtgevers en gebruikers meedenken over hun software, van scope tot volgende versie.*

---

## 2. Kernprincipes

- **Adoptie begint bij de requirements.** Gebruikers die hebben meegedacht, gebruiken de app ook. Alle gebruikers krijgen inspraak, niet alleen de opdrachtgever.
- **De stakeholder is de poortwachter.** Hij beslist. Hoe vaak iets gevraagd wordt, is een signaal om het zichtbaar te maken, geen stemming.
- **Blinde vlekken zichtbaar maken.** Wat gebruikers noemen en de stakeholder niet ("20 keer gevraagd, nieuw voor jou").
- **Terugkoppeling is verplicht.** Wie input gaf, hoort wat ermee gebeurd is (meegenomen, later, niet, met reden). Inspraak zonder terugkoppeling is erger dan geen inspraak.
- **Mens in de lus.** De AI maakt voorstellen, mensen beslissen. Alleen de stakeholder zet een document op `akkoord`.
- **Kader is geen detail.** De eerste stap zet grenzen voor de scope. Details horen in de userstoryfase. De toets: verandert dit wat binnen of buiten de scope valt? Dan is het kader.
- **De consultant stuurt niet in de kaderfase.** Ideeën en adviezen van de consultant komen niet in de antwoorden van de stakeholder terecht.
- **Architectuur is geen scopevraag.** Multi-tenant, API-laag en dergelijke beslist de consultant. Die komen nooit in een vragenlijst voor de stakeholder.

---

## 3. Het hele proces

| Stap | Wat | Wie | Uitkomst |
|------|-----|-----|----------|
| 0 | **De app in één zin.** De enige open vraag. Voorbeeld: "Een app om een rooster te maken voor personeel in een zorginstelling." | Stakeholder | De zin |
| 1 | **Scopevragenlijst genereren.** De skill leidt uit de zin een vragenlijst af (zie 4). | Skill, consultant controleert | `vragenlijst.json` |
| 2 | **Uitzetten en invullen.** Via de tool: project, uitnodigingslinks per persoon, invullen. | Tool, stakeholder (later ook gebruikers) | Antwoorden |
| 3 | **In/out-scopedocument.** De skill verwerkt de antwoorden: Nu = in scope, Later = latere versie, Niet = buiten scope, plus kaderfeiten en "Mis je iets?". | Skill, stakeholder tekent af | `scope.md` |
| 4 | **Personas en userstories.** Personas uit drie vragen: wie gebruikt, wie beheert, wie is betrokken. Meerdere stories per persona, elk proces is een story. Sjabloon: `userstories.md`. | Consultant, stakeholder, gebruikers | `userstories.md` |
| 5 | **MoSCoW.** De stakeholder beoordeelt de stories. Must = "zonder dit gaan we niet live". | Stakeholder | Prioriteiten, MVP-grens |
| 6 | **requirements.md.** Functioneel en technisch apart. Elke requirement verwijst naar een story of randvoorwaarde. | Consultant | `requirements.md` |
| 7 | **features.md, processes.md, pages.md, stylebible.md** | Consultant | Vier documenten |
| 8 | **Mockup** in Claude Design op basis van stap 6 en 7 | Consultant | Werkende mockup |
| 9 | **Klantakkoord** op de mockup. Geen bouwprompt vóór akkoord. | Stakeholder | Akkoord |
| 10 | **Bouwen** in Claude Code, code laten reviewen door een agent | Consultant + Claude Code | De app |

**Onder alles door: `voortgang.md`** in de projectmap. Status per document (`niet gestart`, `concept`, `ter review`, `akkoord`). De skill leest het bij de start, begint nooit aan een stap als de vorige niet op `akkoord` staat, en werkt het bij na elke stap. Een skill onthoudt zelf niets: de staat zit in de bestanden.

---

## 4. Stap 1 in detail: de scopevragenlijst

**Waarom meerkeuze:** de eerste test met een open intake (zie 7) leverde ruis op. Meerkeuze is sneller voor de stakeholder, houdt de consultant uit de lead, en levert per definitie kader op.

**Wat de skill genereert uit de zin:**
- **Kaderfeiten** (één keuze per vraag): aantal medewerkers/gebruikers, aantal locaties, tijden, wie doet het nu, hoe ver vooruit, waarmee werkt men nu. Die bepalen de scope net zo goed.
- **Scope-opties** in 8 tot 10 categorieën, ongeveer 45 opties. Per optie: **Nu / Later / Niet**.
  - Nu = nodig in de eerste versie. Later = wil ik wel, kan wachten. Niet = hoort niet in deze app. Twijfel = Later.
  - Drie keuzes in plaats van een vinkje, omdat anders alles wordt aangevinkt. "Niet" geeft juist kader.
- **Eén optioneel slotveld:** "Mis je iets?" Vangnet, omdat de AI nu de opties bedenkt en wat de AI niet bedenkt anders niet bestaat.

**Regels voor de opties:**
- In de taal van de gebruiker: "Medewerkers ruilen onderling diensten via de app", niet "ruilmodule".
- Geen architectuur of techniek.
- Geen details, alleen wat binnen of buiten scope valt.

**Respondent-UI:** één categorie per pagina met vorige/volgende, zoals tabbladen in een pbix (beter dan één lange lijst, zeker op een telefoon). Tussentijds opslaan.

**Bestanden:** `vragenlijst.json` (voorbeeld voor de roosterapp) en `scope-vragenlijst.html` (werkend prototype, nog als één lange pagina).

---

## 5. Het contract tussen skill en tool

### vragenlijst.json (`scope-vragenlijst/1`)
- `id`, `titel`, `zin`
- `keuzes`: Nu / Later / Niet, met uitleg
- `kader[]`: `id`, `vraag`, `opties[]` (`id`, `tekst`), één keuze
- `categorieen[]`: `id`, `titel`, `opties[]` (`id`, `tekst`), keuze uit `keuzes`
- `slot`: optionele open vraag

### antwoorden (`scope-antwoorden/1`)
- `vragenlijst` (id), `respondent`, `ingevuld` (tijdstip)
- `kader`: kader-id → gekozen optie-id
- `scope`: optie-id → `nu` / `later` / `niet`
- `overig`: tekst

Leg dit contract eerst vast. Dan kunnen skill en tool los van elkaar gebouwd en getest worden.

---

## 6. De tool

### Eerste versie
- Admin logt in en maakt een project aan
- Admin uploadt `vragenlijst.json` in het project
- Admin maakt uitnodigingen: naam → unieke link (lang, willekeurig, met deadline). Bijvoorbeeld Johan → `/yryuihgrf`, Kees → `/ytyuidgdh`
- Respondent opent de link zonder account en vult in (één categorie per pagina)
- Tussentijds opslaan, insturen
- Admin bekijkt de antwoorden en exporteert één JSON per project, met alle respondenten. Een download voor de respondent is dan niet nodig.

### Vastgelegd
- Gehost op een eigen domein (https)
- Stack: CI4 + MySQL
- Claude Code benadert de database via de `mysql`-CLI, niet via MCP:
  - inloggegevens in een optiebestand buiten de projectmap
  - een databasegebruiker met alleen `SELECT` voor Claude; schrijven alleen met een aparte gebruiker op een testdatabase
  - schrijfacties altijd eerst tonen
- Datamodel rond "project" opzetten, zodat de visie (zie 8) er later op past

### Nog te beslissen
- Mag een respondent wijzigen na insturen, tot de deadline?
- Bewaartermijn van namen en antwoorden (AVG)
- Wordt een vragenlijst vastgezet zodra er uitnodigingen zijn?
- Anonieme invoer als optie (eerlijkere input van medewerkers)?
- Herinneringen bij een openstaande uitnodiging?

---

## 7. Wat de test leerde

Eerst is een **open intake** getest (`intake-prompt.md`), voor de roosterapp van een kleine zorginstelling (stakeholder Janny). Resultaat: `contextschets.md`.

- Het kostte ruim een uur. Er kwamen 41 feiten, 38 wensen en 26 open vragen uit. Dat is geen kader meer, maar half de userstory- en requirementsfase, en zonder de gebruikers.
- De consultant was te veel in de lead. Ongeveer de helft van de "wensen" bleek een voorstel van de consultant.
- Een tussenoplossing was labelen: **Feit (F-nn)**, **Wens (W-nn)**, **Advies consultant (A-nn)**, plus een consistentiecheck. Dat ruimde op, maar loste de kern niet op: de structuur gaf te veel ruimte.
- **Besluit:** de open intake wordt vervangen door de meerkeuze-scopevragenlijst. `intake-prompt.md` is daarmee achterhaald. De contextschets blijft bruikbaar als bronmateriaal voor de userstories van de roosterapp.

---

## 8. Visie (niet voor de eerste versie)

De tool groeit uit tot de plek waar opdrachtgever en gebruikers de hele levensloop van hun app volgen:
- Voortgang per project (de stappen uit 3, zichtbaar voor de klant)
- Meerdere respondenten per persona; clusteren van input; blinde vlekken
- Weging en besluit door de stakeholder per cluster, met terugkoppeling aan wie het vroeg
- Ideeënbox, met dezelfde weging Nu / Later / Niet
- Bugs melden
- v2-overzicht, dat zich vult met alles wat op "Later" staat

**Grens:** alles wat alleen de bouwer nodig heeft (taken, sprints, uren) hoort in DevOps of Claude Code, niet in deze tool. Bepaal ook of Edwins bestaande projectentool hierin opgaat of los blijft.

---

## 9. Parkeerlijst

- Schatten en kosten: T-shirtmaten per story, twee rondes MoSCoW (eerst op waarde, daarna met schatting na features.md). Musts samen maximaal ongeveer 60% van de inspanning (vuistregel uit DSDM).
- Hoe de input voor de userstories wordt opgehaald: gesprek, of vragenlijsten per persona via de tool.
- Sjablonen voor requirements.md en de stappen daarna bestaan nog niet. Alleen `userstories.md` is uitgewerkt.
- Een agent in het formulier die doorvraagt ("waarom wil je dat?").
- Macro's of browserstappen in een skill (via opnemen of uitschrijven).

---

## 10. Bestanden

| Bestand | Wat | Status |
|---------|-----|--------|
| `userstories.md` | Sjabloon en werkwijze voor personas en userstories | Bruikbaar |
| `vragenlijst.json` | Voorbeeld-scopevragenlijst roosterapp, contract `scope-vragenlijst/1` | Bruikbaar |
| `scope-vragenlijst.html` | Werkend prototype van de respondent-pagina | Prototype |
| `intake-prompt.md` | Open intake | Achterhaald |
| `contextschets.md` | Resultaat van de open intake, roosterapp | Bronmateriaal |
| `voortgang.md` | Voortgang roosterapp | Bijwerken naar het nieuwe proces |