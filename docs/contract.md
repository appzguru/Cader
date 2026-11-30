# Contract tussen de skill (CDD) en Cader

Cader kent geen inhoud: alles wat een respondent ziet, komt uit `vragenlijst.json`.
De skill maakt dat bestand. Cader levert de antwoorden terug als JSON.
Met dit contract kunnen skill en tool los van elkaar gebouwd en getest worden.

Valideren zonder te uploaden:

```bash
php spark cader:valideer pad/naar/vragenlijst.json
```

## 1. `vragenlijst.json` — schema `scope-vragenlijst/1`

Volledig voorbeeld: [voorbeeld-vragenlijst.json](voorbeeld-vragenlijst.json).

| Veld | Type | Verplicht | Betekenis |
|------|------|-----------|-----------|
| `schema` | `"scope-vragenlijst/1"` | ja | Versie van dit contract |
| `id` | slug | ja | Sleutel van deze vragenlijst, **uniek in heel Cader**, bv. `roosterapp-zorg-v1`. Hiermee haalt de skill later de antwoorden op. |
| `project` | object | nee | Naam en omschrijving voor het project dat Cader aanmaakt (zie 1.0) |
| `titel` | tekst | ja | Kop boven het formulier |
| `zin` | tekst | ja | De app in één zin |
| `intro` | tekst | nee | Korte uitleg op de welkomstpagina |
| `controle` | object | ja | De controlevraag over de zin (zie 1.1) |
| `keuzes` | lijst van 3 | ja | Precies `nu`, `later`, `niet` (zie 1.2) |
| `kader` | lijst | ja (≥ 1) | Kaderfeiten: meerkeuze, één antwoord per vraag (zie 1.3) |
| `categorieen` | lijst | ja (≥ 1) | Scope-opties per categorie (zie 1.4) |
| `slot` | object | nee | Optionele open vraag aan het eind (zie 1.5) |

### 1.0 `project`

```json
"project": { "naam": "Roosterapp De Linde", "omschrijving": "Kleine zorginstelling, stakeholder Janny." }
```

Bij **+ Nieuw project** in Cader maakt Cader in één keer het project én de vragenlijst aan, met deze naam en
omschrijving. Zonder `project`-blok wordt `titel` de projectnaam en `zin` de omschrijving. Bij een vragenlijst
die aan een bestaand project wordt toegevoegd, wordt het blok genegeerd.

**Sleutels (`id`)**: kleine letters, cijfers, `-` en `_`, beginnend met een letter.
Alle id's van kadervragen, kaderopties, categorieën en scope-opties zijn **uniek binnen de hele vragenlijst**.

### 1.1 `controle`

```json
"controle": {
  "vraag": "Klopt deze omschrijving van de app?",
  "keuzes": [
    { "id": "ja",    "tekst": "Ja",    "gevolg": "door" },
    { "id": "bijna", "tekst": "Bijna", "gevolg": "door_met_toelichting", "toelichting": "Wat zou je anders zeggen?" },
    { "id": "nee",   "tekst": "Nee",   "gevolg": "stop_met_toelichting", "toelichting": "Hoe zou jij de app omschrijven?" }
  ]
}
```

`gevolg` is één van:
- `door`: verder met de lijst
- `door_met_toelichting`: eerst het toelichtingsveld invullen, daarna verder
- `stop_met_toelichting`: toelichting invullen, daarna stopt de lijst met een bedankje. De respondent stuurt dan alleen de controlevraag in.

`toelichting` (de vraag boven het tekstveld) is verplicht bij de twee `*_met_toelichting`-gevolgen.

### 1.2 `keuzes`

```json
"keuzes": [
  { "id": "nu",    "tekst": "Nu",    "uitleg": "Nodig in de eerste versie" },
  { "id": "later", "tekst": "Later", "uitleg": "Wil ik wel, maar het kan wachten" },
  { "id": "niet",  "tekst": "Niet",  "uitleg": "Hoort niet in deze app" }
]
```

De id's liggen vast (`nu`, `later`, `niet`). `tekst` en `uitleg` mag de skill aanpassen.

### 1.3 `kader[]`

```json
{ "id": "k-medewerkers", "vraag": "Hoeveel medewerkers worden ingeroosterd?",
  "opties": [ { "id": "k-medewerkers-1", "tekst": "Minder dan 15" }, ... ] }
```

Minstens 2 opties per vraag. De respondent kiest er precies één.

### 1.4 `categorieen[]`

```json
{ "id": "c-ruilen", "titel": "Ruilen en vervangen", "uitleg": "optioneel",
  "opties": [ { "id": "o-ruilen-onderling", "tekst": "Medewerkers ruilen onderling diensten via de app" }, ... ] }
```

Elke categorie is een **feature**. Cader vraagt in een trechter:
1. **Eerste ronde:** op één pagina kiest de respondent per categorie `nu`, `later` of `niet`
   (titel, de optionele `uitleg`, en uitklapbaar welke opties eronder vallen).
2. **Verdieping:** alleen voor de categorieën op `nu` volgt een pagina waarop de respondent per optie
   `nu`, `later` of `niet` kiest. Categorieën op `later`/`niet` worden niet verder uitgevraagd.

De skill hoeft hier niets voor te doen: dezelfde `categorieen` met opties werken voor beide rondes.

### 1.5 `slot`

```json
"slot": { "vraag": "Mis je iets?", "uitleg": "Iets wat er niet tussen stond, maar wat jij belangrijk vindt." }
```

## 2. Antwoorden — schema `scope-antwoorden/1`

Eén object per respondent:

```json
{
  "schema": "scope-antwoorden/1",
  "vragenlijst": "roosterapp-zorg-v1",
  "respondent": "Henk",
  "status": "ingestuurd",
  "ingevuld": "2026-11-29T14:03:11+01:00",
  "controle": { "keuze": "bijna", "toelichting": "Het gaat ook om de nachtdiensten." },
  "kader": { "k-medewerkers": "k-medewerkers-2" },
  "features": { "c-ruilen": "nu", "c-verlof": "later" },
  "scope": { "o-ruilen-onderling": "nu", "o-ruilen-goedkeuring": "later" },
  "overig": "Vrije tekst bij 'Mis je iets?'"
}
```

- `status`: `open` (nog niet begonnen), `bezig` (tussentijds opgeslagen) of `ingestuurd`.
- `ingevuld`: tijdstip van insturen (ISO 8601), of `null` als nog niet ingestuurd.
- `controle`: `null` als nog niet beantwoord. `toelichting` is `null` bij `ja`.
- Bij een controle-gevolg `stop_met_toelichting` zijn `kader` en `scope` leeg.
- `features`: keuze per categorie-id (eerste ronde van de trechter).
- `scope`: keuzes per optie, **alleen voor categorieën met feature `nu`**. Voor een optie in een categorie op
  `later`/`niet` geldt de keuze van de feature ("afgeleid"). Antwoorden van vóór de trechter hebben geen
  `features` (leeg object); dan staan alle opties in `scope`.
- `kader`/`features`/`scope` bevatten alleen beantwoorde vragen. Bij `ingestuurd` met `door*`-gevolg zijn alle
  kadervragen en features beantwoord, en alle opties van de features op `nu`.

## 3. Export per project — schema `scope-export/1`

Wat `php spark cader:export <vragenlijst-id | project-uuid> --no-header` en de knop "Download JSON" leveren.
Met een vragenlijst-id bevat `vragenlijsten` alleen die ene vragenlijst; met een project-uuid alle vragenlijsten van het project.

```json
{
  "schema": "scope-export/1",
  "geexporteerd": "2026-11-29T15:00:00+01:00",
  "project": { "id": "3f2b8c1e-9a4d-4e7b-8c21-5d6f7a8b9c0d", "naam": "Roosterapp De Linde", "omschrijving": "..." },
  "vragenlijsten": [
    { "vragenlijst": { ...de volledige vragenlijst.json... },
      "antwoorden": [ { ...scope-antwoorden/1... }, ... ] }
  ]
}
```

Een project kan meerdere vragenlijsten hebben. Een vragenlijst wordt niet meer aangepast zodra er
uitnodigingen zijn; een nieuwe versie is een nieuwe vragenlijst met een nieuwe `id`.

Antwoorden ophalen vanuit een willekeurige projectmap:

```bash
ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:export roosterapp-zorg-v1 --no-header" > antwoorden.json
```
