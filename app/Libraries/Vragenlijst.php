<?php

namespace App\Libraries;

/**
 * Alles wat Cader weet over het contract `scope-vragenlijst/1` en `scope-antwoorden/1`
 * (zie docs/contract.md). Puur: geen database, geen request.
 */
final class Vragenlijst
{
    public const SCHEMA           = 'scope-vragenlijst/1';
    public const SCHEMA_ANTWOORD  = 'scope-antwoorden/1';
    public const SCHEMA_EXPORT    = 'scope-export/1';
    public const SCOPE_KEUZES     = ['nu', 'later', 'niet'];
    public const GEVOLGEN         = ['door', 'door_met_toelichting', 'stop_met_toelichting'];
    private const ID_PATROON      = '/^[a-z][a-z0-9_-]{0,79}$/';

    /**
     * Leest JSON-tekst. Geeft [vragenlijst|null, foutmeldingen].
     *
     * @return array{0: array<string, mixed>|null, 1: list<string>}
     */
    public static function lees(string $json): array
    {
        $json = trim(preg_replace('/^\xEF\xBB\xBF/', '', $json) ?? '');
        if ($json === '') {
            return [null, ['Er is geen JSON aangeleverd.']];
        }

        try {
            $data = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return [null, ['Dit is geen geldige JSON: ' . $e->getMessage()]];
        }

        if (! is_array($data) || array_is_list($data)) {
            return [null, ['De JSON moet één object zijn ({ ... }).']];
        }

        $fouten = self::valideer($data);

        return [$fouten === [] ? $data : null, $fouten];
    }

    /**
     * Controleert een vragenlijst tegen het contract.
     *
     * @param array<string, mixed> $v
     *
     * @return list<string> foutmeldingen in het Nederlands; leeg = geldig
     */
    public static function valideer(array $v): array
    {
        $f     = [];
        $ids   = [];
        $isTekst = static fn ($x): bool => is_string($x) && trim($x) !== '';
        $checkId = static function ($id, string $waar) use (&$f, &$ids): void {
            if (! is_string($id) || ! preg_match(self::ID_PATROON, $id)) {
                $f[] = "{$waar}: id " . json_encode($id) . ' is ongeldig (kleine letters, cijfers, - en _, begint met een letter).';

                return;
            }
            if (isset($ids[$id])) {
                $f[] = "{$waar}: id \"{$id}\" komt al voor bij {$ids[$id]}. Id's moeten uniek zijn.";

                return;
            }
            $ids[$id] = $waar;
        };

        if (($v['schema'] ?? null) !== self::SCHEMA) {
            $f[] = 'Veld "schema" moet "' . self::SCHEMA . '" zijn.';
        }
        if (! is_string($v['id'] ?? null) || ! preg_match(self::ID_PATROON, $v['id'])) {
            $f[] = 'Veld "id" ontbreekt of is ongeldig (bv. "roosterapp-v1").';
        }
        foreach (['titel', 'zin'] as $veld) {
            if (! $isTekst($v[$veld] ?? null)) {
                $f[] = "Veld \"{$veld}\" ontbreekt of is leeg.";
            }
        }
        if (isset($v['intro']) && ! is_string($v['intro'])) {
            $f[] = 'Veld "intro" moet tekst zijn.';
        }
        if (isset($v['project'])) {
            $p = $v['project'];
            if (! is_array($p) || ! $isTekst($p['naam'] ?? null)) {
                $f[] = 'Veld "project" moet een "naam" hebben (of laat het veld weg).';
            } elseif (isset($p['omschrijving']) && ! is_string($p['omschrijving'])) {
                $f[] = 'Veld "project.omschrijving" moet tekst zijn.';
            }
        }

        // controle
        $c = $v['controle'] ?? null;
        if (! is_array($c) || ! $isTekst($c['vraag'] ?? null) || ! is_array($c['keuzes'] ?? null) || count($c['keuzes']) < 2) {
            $f[] = 'Veld "controle" moet een "vraag" en minstens 2 "keuzes" hebben.';
        } else {
            $cIds = [];
            foreach (array_values($c['keuzes']) as $i => $k) {
                $waar = 'controle.keuzes[' . $i . ']';
                if (! is_array($k) || ! is_string($k['id'] ?? null) || ! preg_match(self::ID_PATROON, $k['id']) || ! $isTekst($k['tekst'] ?? null)) {
                    $f[] = "{$waar}: heeft een geldige \"id\" en \"tekst\" nodig.";

                    continue;
                }
                if (isset($cIds[$k['id']])) {
                    $f[] = "{$waar}: id \"{$k['id']}\" komt dubbel voor.";
                }
                $cIds[$k['id']] = true;
                if (! in_array($k['gevolg'] ?? null, self::GEVOLGEN, true)) {
                    $f[] = "{$waar}: \"gevolg\" moet één van " . implode(', ', self::GEVOLGEN) . ' zijn.';
                } elseif ($k['gevolg'] !== 'door' && ! $isTekst($k['toelichting'] ?? null)) {
                    $f[] = "{$waar}: bij gevolg \"{$k['gevolg']}\" is \"toelichting\" (de vraag boven het tekstveld) verplicht.";
                }
            }
        }

        // keuzes nu/later/niet
        $k = $v['keuzes'] ?? null;
        $kIds = is_array($k) ? array_map(static fn ($x) => is_array($x) ? ($x['id'] ?? null) : null, $k) : [];
        if (! is_array($k) || $kIds !== self::SCOPE_KEUZES) {
            $f[] = 'Veld "keuzes" moet precies drie keuzes hebben met id "nu", "later" en "niet", in die volgorde.';
        } else {
            foreach ($k as $i => $keuze) {
                if (! $isTekst($keuze['tekst'] ?? null)) {
                    $f[] = "keuzes[{$i}]: \"tekst\" ontbreekt.";
                }
            }
        }

        // kader
        if (! is_array($v['kader'] ?? null) || ! array_is_list($v['kader']) || $v['kader'] === []) {
            $f[] = 'Veld "kader" moet een lijst met minstens één kadervraag zijn.';
        } else {
            foreach ($v['kader'] as $i => $vraag) {
                $waar = "kader[{$i}]";
                if (! is_array($vraag)) {
                    $f[] = "{$waar}: moet een object zijn.";

                    continue;
                }
                $checkId($vraag['id'] ?? null, $waar);
                if (! $isTekst($vraag['vraag'] ?? null)) {
                    $f[] = "{$waar}: \"vraag\" ontbreekt.";
                }
                self::checkOpties($vraag['opties'] ?? null, $waar, 2, $f, $checkId, $isTekst);
            }
        }

        // categorieën
        if (! is_array($v['categorieen'] ?? null) || ! array_is_list($v['categorieen']) || $v['categorieen'] === []) {
            $f[] = 'Veld "categorieen" moet een lijst met minstens één categorie zijn.';
        } else {
            foreach ($v['categorieen'] as $i => $cat) {
                $waar = "categorieen[{$i}]";
                if (! is_array($cat)) {
                    $f[] = "{$waar}: moet een object zijn.";

                    continue;
                }
                $checkId($cat['id'] ?? null, $waar);
                if (! $isTekst($cat['titel'] ?? null)) {
                    $f[] = "{$waar}: \"titel\" ontbreekt.";
                }
                self::checkOpties($cat['opties'] ?? null, $waar, 1, $f, $checkId, $isTekst);
            }
        }

        // slot
        if (isset($v['slot']) && (! is_array($v['slot']) || ! $isTekst($v['slot']['vraag'] ?? null))) {
            $f[] = 'Veld "slot" moet een "vraag" hebben (of laat het veld weg).';
        }

        return $f;
    }

    /**
     * @param list<string> $f
     */
    private static function checkOpties(mixed $opties, string $waar, int $min, array &$f, callable $checkId, callable $isTekst): void
    {
        if (! is_array($opties) || ! array_is_list($opties) || count($opties) < $min) {
            $f[] = "{$waar}: \"opties\" moet een lijst met minstens {$min} optie(s) zijn.";

            return;
        }
        foreach ($opties as $j => $o) {
            $w = "{$waar}.opties[{$j}]";
            if (! is_array($o)) {
                $f[] = "{$w}: moet een object zijn.";

                continue;
            }
            $checkId($o['id'] ?? null, $w);
            if (! $isTekst($o['tekst'] ?? null)) {
                $f[] = "{$w}: \"tekst\" ontbreekt.";
            }
        }
    }

    /**
     * Naam en omschrijving voor een nieuw project uit deze vragenlijst.
     * Zonder "project"-blok: de titel en de zin.
     *
     * @return array{naam: string, omschrijving: string|null}
     */
    public static function projectGegevens(array $v): array
    {
        $oms = trim((string) ($v['project']['omschrijving'] ?? $v['zin']));

        return [
            'naam'         => mb_substr(trim((string) ($v['project']['naam'] ?? $v['titel'])), 0, 150),
            'omschrijving' => $oms === '' ? null : $oms,
        ];
    }

    /** @return int aantal scope-opties */
    public static function aantalOpties(array $v): int
    {
        return array_sum(array_map(static fn ($c) => count($c['opties']), $v['categorieen']));
    }

    /** Het gevolg van een controle-keuze, of null als de keuze niet bestaat. */
    public static function gevolg(array $v, ?string $keuze): ?string
    {
        foreach ($v['controle']['keuzes'] as $k) {
            if ($k['id'] === $keuze) {
                return $k['gevolg'];
            }
        }

        return null;
    }

    /** Lege antwoordstructuur. */
    public static function leegAntwoord(): array
    {
        return ['controle' => null, 'kader' => [], 'features' => [], 'scope' => [], 'overig' => ''];
    }

    /**
     * Houdt alleen antwoorden over die bij deze vragenlijst horen, met geldige waarden.
     * Zo kan een gemanipuleerd verzoek nooit rommel opslaan.
     */
    public static function schoon(array $v, mixed $in): array
    {
        $uit = self::leegAntwoord();
        if (! is_array($in)) {
            return $uit;
        }

        $c = $in['controle'] ?? null;
        if (is_array($c) && self::gevolg($v, $c['keuze'] ?? null) !== null) {
            $toel            = is_string($c['toelichting'] ?? null) ? mb_substr(trim($c['toelichting']), 0, 2000) : '';
            $uit['controle'] = [
                'keuze'       => $c['keuze'],
                'toelichting' => self::gevolg($v, $c['keuze']) === 'door' || $toel === '' ? null : $toel,
            ];
        }

        $kaderIn = is_array($in['kader'] ?? null) ? $in['kader'] : [];
        foreach ($v['kader'] as $vraag) {
            $gekozen = $kaderIn[$vraag['id']] ?? null;
            foreach ($vraag['opties'] as $o) {
                if ($o['id'] === $gekozen) {
                    $uit['kader'][$vraag['id']] = $gekozen;
                }
            }
        }

        $featIn = is_array($in['features'] ?? null) ? $in['features'] : [];
        foreach ($v['categorieen'] as $cat) {
            $w = $featIn[$cat['id']] ?? null;
            if (in_array($w, self::SCOPE_KEUZES, true)) {
                $uit['features'][$cat['id']] = $w;
            }
        }

        $scopeIn = is_array($in['scope'] ?? null) ? $in['scope'] : [];
        foreach ($v['categorieen'] as $cat) {
            foreach ($cat['opties'] as $o) {
                $w = $scopeIn[$o['id']] ?? null;
                if (in_array($w, self::SCOPE_KEUZES, true)) {
                    $uit['scope'][$o['id']] = $w;
                }
            }
        }

        if (isset($v['slot']) && is_string($in['overig'] ?? null)) {
            $uit['overig'] = mb_substr(trim($in['overig']), 0, 5000);
        }

        return $uit;
    }

    /**
     * Wat nog ontbreekt voordat iemand kan insturen. Leeg = klaar.
     *
     * @return list<string>
     */
    public static function ontbreekt(array $v, array $a): array
    {
        $mis    = [];
        $gevolg = self::gevolg($v, $a['controle']['keuze'] ?? null);
        if ($gevolg === null) {
            return ['De vraag of de omschrijving klopt.'];
        }
        if ($gevolg !== 'door' && ($a['controle']['toelichting'] ?? null) === null) {
            $mis[] = 'Je toelichting bij de omschrijving.';
        }
        if ($gevolg === 'stop_met_toelichting') {
            return $mis;
        }

        $kaderOpen = 0;
        foreach ($v['kader'] as $vraag) {
            if (! isset($a['kader'][$vraag['id']])) {
                $kaderOpen++;
            }
        }
        if ($kaderOpen > 0) {
            $mis[] = "Over de organisatie: nog {$kaderOpen} vra" . ($kaderOpen === 1 ? 'ag' : 'gen') . ' open.';
        }
        $featOpen = count(array_filter($v['categorieen'], static fn ($c) => ! isset($a['features'][$c['id']])));
        if ($featOpen > 0) {
            $mis[] = "Wat moet de app kunnen: nog {$featOpen} " . ($featOpen === 1 ? 'onderwerp' : 'onderwerpen') . ' open.';
        }
        foreach ($v['categorieen'] as $cat) {
            if (($a['features'][$cat['id']] ?? null) !== 'nu') {
                continue;
            }
            $open = 0;
            foreach ($cat['opties'] as $o) {
                if (! isset($a['scope'][$o['id']])) {
                    $open++;
                }
            }
            if ($open > 0) {
                $mis[] = "{$cat['titel']}: nog {$open} " . ($open === 1 ? 'onderdeel' : 'onderdelen') . ' open.';
            }
        }

        return $mis;
    }

    /**
     * De trechter: de categorieën (features) die iemand op Nu zette. Alleen daarvan worden de
     * losse opties gevraagd. Antwoorden zonder "features" (van vóór de trechter): alle categorieën.
     *
     * @return list<array<string, mixed>>
     */
    public static function verdiepen(array $v, array $a): array
    {
        $features = (array) ($a['features'] ?? []);
        if ($features === []) {
            return $v['categorieen'];
        }

        return array_values(array_filter($v['categorieen'], static fn ($c) => ($features[$c['id']] ?? null) === 'nu'));
    }

    /**
     * Een uitnodigingsrij als `scope-antwoorden/1`.
     */
    public static function alsAntwoord(array $v, array $uitnodiging): array
    {
        $a = json_decode($uitnodiging['antwoorden'] ?? '', true);
        $a = is_array($a) ? array_merge(self::leegAntwoord(), $a) : self::leegAntwoord();

        if (($a['controle']['keuze'] ?? null) !== null && self::gevolg($v, $a['controle']['keuze']) === 'stop_met_toelichting') {
            $a['kader']    = [];
            $a['features'] = [];
            $a['scope']    = [];
        }

        // Alleen opties van features op Nu: wie een feature later op Later zette, heeft oude
        // optie-keuzes die niet meer gelden.
        $scope = [];
        foreach (self::verdiepen($v, $a) as $cat) {
            foreach ($cat['opties'] as $o) {
                if (isset($a['scope'][$o['id']])) {
                    $scope[$o['id']] = $a['scope'][$o['id']];
                }
            }
        }
        $a['scope'] = $scope;

        return [
            'schema'      => self::SCHEMA_ANTWOORD,
            'vragenlijst' => $v['id'],
            'respondent'  => $uitnodiging['naam'],
            'status'      => $uitnodiging['status'],
            'ingevuld'    => self::iso($uitnodiging['ingestuurd'] ?? null),
            'controle'    => $a['controle'],
            'kader'       => (object) $a['kader'],
            'features'    => (object) $a['features'],
            'scope'       => (object) $a['scope'],
            'overig'      => $a['overig'],
        ];
    }

    public static function iso(?string $datetime): ?string
    {
        if ($datetime === null || $datetime === '') {
            return null;
        }

        return (new \DateTimeImmutable($datetime, new \DateTimeZone(config('App')->appTimezone)))->format(DATE_ATOM);
    }
}
