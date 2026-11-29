# CADEREN

**De werkwijze.**
Het systeem waarmee je samen met de mensen voor wie gebouwd wordt vaststelt wat er gebouwd wordt. Caderen is de lijm tussen de bouw en het echt begrijpen van de opdracht.

---

## In één zin
Caderen is het samen afbakenen van een opdracht: van één zin, via de keuzes van werkgroep en stakeholders, naar een door de beslisser vastgesteld kader van MVP, v2 en buiten scope.

## Waarom
- **Adoptie begint bij de requirements.** Mensen die hebben meegedacht, gebruiken de app ook. Zij herkennen hun eigen inbreng erin.
- **Een open vraag als "wat wil je?" is moeilijk. Kiezen is makkelijk.** Daarom meerkeuze in plaats van een open intake.
- **Kader is geen detail.** Caderen zet grenzen. Hoe iets precies werkt, komt later.

## Kernprincipes
1. **Iedereen die het raakt, krijgt inspraak.** Niet alleen de opdrachtgever, ook de mensen die er straks mee werken.
2. **De beslisser is de poortwachter.** Hoe vaak iets gekozen wordt, is een signaal om het zichtbaar te maken, geen stemming.
3. **Blinde vlekken zichtbaar maken.** Juist wat de beslisser zelf niet had bedacht, is waardevol.
4. **Terugkoppeling hoort erbij.** Wie input gaf, hoort wat ermee gebeurd is. Inspraak zonder terugkoppeling is erger dan geen inspraak.
5. **Vooraf duidelijk:** "Jij denkt mee, de beslisser beslist."
6. **De consultant leidt de vraagstelling, niet de antwoorden.** Hij formuleert de zin en controleert de vragenlijst, maar vult niet in namens de klant.
7. **Geen techniek in de vragen.** Architectuur is de keuze van de consultant, geen scopevraag.

## De stappen

| Stap | Wat | Wie |
|------|-----|-----|
| 1 | **De app in één zin.** De consultant schrijft hem, op basis van zijn gesprek met de klant. | Consultant |
| 2 | **Vragenlijst maken en controleren.** CDD genereert de vragenlijst uit de zin; de consultant controleert de opties. | Consultant (met CDD) |
| 3 | **Uitzetten in Cader.** Project, vragenlijst, uitnodigingslinks met deadline. | Consultant |
| 4 | **Invullen.** Eerst de controlevraag over de omschrijving, dan de kaderfeiten, dan per optie Nu / Later / Niet, en optioneel "Mis je iets?". | Werkgroep, stakeholders |
| 5 | **Controle op de omschrijving.** Kiest iemand "Nee", dan past de consultant de zin aan en begint opnieuw bij stap 2. | Consultant |
| 6 | **Kader opstellen.** De antwoorden worden een in/out-scopedocument: Nu → MVP, Later → v2, Niet → buiten scope. Met per optie wie wat koos. | Consultant (met CDD) |
| 7 | **Vaststellen.** De beslisser legt vast wat MVP is en wat v2 wordt, en tekent af. | Beslisser |
| 8 | **Terugkoppelen.** Iedereen die invulde, hoort wat er met zijn keuzes is gebeurd. | Consultant |

Daarna gaat het vastgestelde kader naar CDD, waar het wordt uitgewerkt tot userstories, requirements en de rest.

## De drie keuzes
- **Nu** = nodig in de eerste versie
- **Later** = wil ik wel, maar het kan wachten
- **Niet** = hoort niet in deze app
- Twijfel? Kies Later.

Drie keuzes in plaats van een vinkje, omdat bij een vinkje alles wordt aangevinkt. Juist "Niet" geeft kader.

## Rollen
| Rol | Doet |
|-----|------|
| **Consultant** | Formuleert de zin, controleert de vragenlijst, zet uit, maakt het kader op, koppelt terug |
| **Werkgroep** | Bepaalt de behoefte |
| **Stakeholders** | Hebben inspraak vanuit hun eigen rol |
| **Beslisser** | Stelt vast wat MVP is en wat v2 wordt |

## Wat de test leerde
Een eerste versie met een open intake (één gesprek, open vragen, de consultant aan het woord) kostte ruim een uur en leverde 41 feiten, 38 wensen en 26 open vragen op. Dat was geen kader meer maar half een specificatie, en de helft van de "wensen" bleek van de consultant zelf te komen. Daarom werkt caderen nu met meerkeuze, en heeft de consultant alleen de lead bij de vraagstelling.

## Verhouding tot de andere twee
- **Cader** is de online tool waarin stap 3, 4 en (later) 7 en 8 gebeuren.
- **CDD** maakt de vragenlijst (stap 2), verwerkt de antwoorden (stap 6) en neemt het daarna over. Stakeholders zien CDD nooit.

**Vuistregel voor de grens:** alles waarbij niet-technische mensen input geven of beslissen, is caderen. Alles wat de consultant en de agents daarmee doen, is CDD.
