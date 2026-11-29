# CADER

**De online tool.**
*Compleet Anders Denken, Eensgezind Resultaat.*

---

## In één zin
Cader is een online tool waarin de werkgroep, de stakeholders en de beslisser samen vaststellen wat er gebouwd wordt: wat in de eerste versie (MVP) komt, wat later (v2) en wat niet.

## Wat het is, en wat niet
- **Wel:** een tool voor de mensen die bepalen wát er gebouwd wordt. Zij zien vragen in hun eigen taal, kiezen, en zien wat er met hun inbreng gebeurt.
- **Niet:** een framework, een projectbeheertool of een developertool. Cader laat geen technische kant zien: geen tickets, sprints, code of architectuur. Dat hoort bij CDD.

## Voor wie
| Rol | Wat ze doen in Cader |
|-----|----------------------|
| **Consultant (admin)** | Maakt projecten, zet vragenlijsten klaar, nodigt mensen uit, haalt de uitkomst op |
| **Werkgroep** | Bepaalt de behoefte: vult in wat nodig is |
| **Stakeholders** | Krijgen inspraak: vullen in vanuit hun eigen rol |
| **Beslisser** | Legt vast wat MVP is en wat v2 wordt |

Respondenten hebben geen account nodig. Ze werken via een persoonlijke link.

## Eerste versie

**Admin (consultant)**
- Inloggen
- Project aanmaken
- Vragenlijst uploaden (`vragenlijst.json`, gemaakt in CDD)
- Uitnodigingen maken: naam → unieke link, lang en willekeurig, met deadline
  - Johan → `/yryuihgrf`
  - Kees → `/ytyuidgdh`
- Antwoorden bekijken per respondent
- Export: één JSON per project met alle antwoorden. Of CDD haalt ze rechtstreeks uit de database.

**Respondent**
1. **Controlevraag** (helemaal vooraan): "Klopt deze omschrijving van de app?"
   - Ja → door
   - Bijna → "Wat zou je anders zeggen?", daarna door
   - Nee → "Hoe zou jij de app omschrijven?", daarna stopt de lijst met een bedankje. De admin ziet dat iemand is afgehaakt op de omschrijving.
2. **Kaderfeiten:** meerkeuzevragen over de organisatie, één keuze per vraag
3. **Scope:** één categorie per pagina, met vorige/volgende (zoals tabbladen in een pbix). Per optie **Nu / Later / Niet**.
4. **Mis je iets?** Optioneel open veld
5. Tussentijds opslaan, insturen

## Vastgelegd
- Gehost op een eigen domein, via https
- Stack: CI4 + MySQL
- Geen account voor respondenten, alleen de persoonlijke link
- Cader kent geen inhoud: alles komt uit de vragenlijst. Dezelfde tool werkt voor elk project.
- Datamodel rond "project", zodat de visie er later op past

## Nog te beslissen
- Mag een respondent wijzigen na insturen, tot de deadline?
- Bewaartermijn van namen en antwoorden (AVG)
- Wordt een vragenlijst vastgezet zodra er uitnodigingen zijn?
- Anoniem invullen als optie (eerlijkere input van medewerkers)?
- Herinneringen bij openstaande uitnodigingen?
- Export via een knop/URL, of directe databasetoegang vanuit CDD? (Hangt af van wat de hosting toestaat.)

## Visie (niet voor de eerste versie)
- De beslisser ziet per optie wie wat koos, en legt per optie vast: MVP, v2 of niet
- **Blinde vlekken:** wat gebruikers noemen en de beslisser niet
- **Terugkoppeling** aan wie input gaf: meegenomen, later, niet, met reden
- Voortgang per project, zichtbaar voor de klant
- Ideeënbox en bugs melden, met dezelfde weging Nu / Later / Niet
- Een v2-overzicht dat zich vult met alles wat op "Later" staat

**Grens:** alles wat alleen de bouwer nodig heeft, hoort niet in Cader maar in CDD.

## Verhouding tot de andere twee
- **Caderen** is de werkwijze. Cader is de tool waarin het gebeurt.
- **CDD** levert de vragenlijst aan Cader en verwerkt wat eruit komt. Stakeholders zien CDD nooit.
