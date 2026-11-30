# Cader

De online tool waarin opdrachtgevers en gebruikers vastleggen wat er gebouwd wordt
(zie [CADER-framework/CADER.md](CADER-framework/CADER.md)). Live: https://cader.minisaas.nl

Stack: CodeIgniter 4.7.6 (framework-zip, `system/` zit in de repo, geen composer nodig) + MariaDB 10.6, PHP 8.3.
Taal: alles Nederlands, ook code-namen (projecten, vragenlijsten, uitnodigingen).

## De flow (v1)
1. Admin (alleen Edwin) logt in op `/admin` — e-mail + hash in `.env` (`cader.adminEmail`, `cader.adminPasswordHash`).
2. **+ Nieuw project** → `vragenlijst.json` uploaden of plakken (wordt gevalideerd). Project én vragenlijst worden
   in één keer aangemaakt; naam/omschrijving komen uit het `project`-blok (of `titel`/`zin`).
3. Namen invullen → per naam een unieke link `/<24 tekens>`. Na de eerste uitnodiging staat de vragenlijst op slot.
4. Respondent opent link (geen account), vult in via een trechter: eerst per onderwerp (categorie) Nu/Later/Niet,
   daarna alleen de onderwerpen op Nu per optie. Alles wordt automatisch bewaard. Insturen = formulier dicht.
   Admin kan heropenen.
5. Antwoorden ophalen met de vragenlijst-id uit de JSON (uniek in heel Cader):
   `ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:export <vragenlijst-id> --no-header"`.

## Het contract
[docs/contract.md](docs/contract.md) — `scope-vragenlijst/1`, `scope-antwoorden/1`, `scope-export/1`.
Alle kennis van het contract zit in [app/Libraries/Vragenlijst.php](app/Libraries/Vragenlijst.php) (puur, geen DB).
Voorbeeld: [docs/voorbeeld-vragenlijst.json](docs/voorbeeld-vragenlijst.json). Wijzig je het contract, werk dan alle drie bij.

## Code
- `app/Controllers/Admin/*` — admin (filter `admin`, zie `app/Filters/AdminAuth.php`)
- `app/Controllers/Invullen.php` + `public/js/invullen.js` — respondentformulier (vanilla JS, geen build)
- `app/Commands/*` — `cader:valideer`, `cader:export`, `cader:projecten`, `cader:wachtwoord`
- Datamodel: `projecten → vragenlijsten → uitnodigingen` (FK's met CASCADE). Elke rij heeft een `uuid`; admin-URL's
  gebruiken alleen die (`(:uuid)`-placeholder in Routes.php), het int-`id` is intern voor FK's. Antwoorden staan als JSON in
  `uitnodigingen.antwoorden`. Schemawijzigingen = nieuwe migratie in `app/Database/Migrations`.
- CSRF staat globaal aan (sessie-gebaseerd, token regenereert niet); fetch stuurt `X-CSRF-TOKEN`.

## Commando's
```bash
php spark cader:valideer docs/voorbeeld-vragenlijst.json   # of: ... | php spark cader:valideer --stdin
php spark cader:projecten
php spark cader:export roosterapp-zorg-v1 --no-header > export.json   # of een project-uuid
```

## Lokaal draaien
Er is geen lokale MySQL; lokaal draait tegen de live database via een tunnel (`.env` wijst naar 127.0.0.1:3307):
```bash
ssh -N -L 3307:127.0.0.1:3306 cader     # tunnel open laten staan
php spark serve                          # http://localhost:8080
```
Er is geen testdatabase: testdata maak je in een project en ruim je op door het project te verwijderen.

## Uitrollen
"Deploy" = `bash deploy.sh`. Vereist een schone werkboom (eerst committen). Pusht naar
`git@github.com:appzguru/Cader.git`, pakt HEAD uit op de server via SSH (alias `cader`), verwijdert weggehaalde
bestanden, draait migraties. De server-`.env` staat in `~/domains/minisaas.nl/public_html/cader/.env`
(buiten de webroot `public/`) en wordt nooit overschreven. Admin-wachtwoord wijzigen:
`ssh cader "cd domains/minisaas.nl/public_html/cader && php spark cader:wachtwoord"`.

## Skills (`/cader-<doel>`)
Elke skill voor de Cader-werkwijze heet `/cader-<doel>`. De bron staat in [skills/](skills/); installeren in
`~/.claude/skills` (met `docs/contract.md` en het voorbeeld als referentie) gaat met `bash skills/installeer.sh`.
Draai dat opnieuw na elke wijziging aan een skill of aan het contract.
- `/cader-vragenlijst` — maakt `vragenlijst.json` + `voortgang.md` in een projectmap, valideert via
  `ssh cader … cader:valideer --stdin`.
- `/cader-scope` — haalt antwoorden op naar `antwoorden/<id>_alle.json`, schrijft per invuller
  `antwoorden/<id>_<naam>.md` en maakt `scope.md` (voorstel MVP/v2/buiten scope). Het rekenwerk zit in
  `skills/cader-scope/scripts/verwerk.php` (getest op `docs/voorbeeld-export.json`, die lokaal staat en niet in git
  hoort: echte antwoorden).
