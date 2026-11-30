<?php
/**
 * Cader — verwerkt een export (scope-export/1) tot leesbare bestanden.
 *
 *   php verwerk.php <export.json> <projectmap> [vragenlijst-id]
 *
 * Schrijft in <projectmap>:
 *   antwoorden/<id>_<naam>.md   per ingestuurde of lopende respondent
 *   scope-concept.md            het rekenwerk voor scope.md (tellingen, voorstel per optie),
 *                               met <!-- CLAUDE: ... -->-plekken voor het denkwerk
 *
 * Telregels:
 * - Alleen ingestuurde lijsten tellen mee. Wie op de omschrijving "stop" koos, telt niet mee voor kader/scope.
 * - Voorstel per optie = de meest gekozen keuze. Bij gelijkspel: Later ("twijfel = Later").
 * - Verdeeld (⚠) = de meest gekozen keuze haalt minder dan 2/3 van de stemmen.
 * - Trechter: "features" is de keuze per categorie (eerste ronde). Alleen bij Nu zijn de opties gevraagd;
 *   bij Later/Niet krijgen de opties de keuze van de feature ("afgeleid").
 */

if ($argc < 3) {
    fwrite(STDERR, "Gebruik: php verwerk.php <export.json> <projectmap> [vragenlijst-id]\n");
    exit(1);
}
[$_, $bron, $map] = $argv;
$gewenst = $argv[3] ?? null;

$tekst = @file_get_contents($bron);
if ($tekst === false) {
    fwrite(STDERR, "Kan {$bron} niet lezen.\n");
    exit(1);
}
$tekst = preg_replace('/^\xEF\xBB\xBF/', '', $tekst);
$e = json_decode($tekst, true);
if (! is_array($e) || ($e['schema'] ?? null) !== 'scope-export/1') {
    fwrite(STDERR, "{$bron} is geen geldige Cader-export (scope-export/1). Haal hem opnieuw op via bash (niet via PowerShell-redirect).\n");
    exit(1);
}

$lijsten = $e['vragenlijsten'];
if ($gewenst !== null) {
    $lijsten = array_values(array_filter($lijsten, fn ($l) => $l['vragenlijst']['id'] === $gewenst));
}
if (count($lijsten) !== 1) {
    fwrite(STDERR, 'Verwacht precies één vragenlijst in de export, gevonden: ' . count($lijsten) . ". Geef de vragenlijst-id als derde argument.\n");
    exit(1);
}

$v          = $lijsten[0]['vragenlijst'];
$antwoorden = $lijsten[0]['antwoorden'];
$id         = $v['id'];
$keuzeTekst = array_column($v['keuzes'], 'tekst', 'id');
$controle   = [];
foreach ($v['controle']['keuzes'] as $k) {
    $controle[$k['id']] = $k;
}
$KEUZES = ['nu', 'later', 'niet'];

$md   = fn (string $s): string => str_replace(['|', "\r\n", "\n"], ['\|', ' ', ' '], trim($s));
$slug = function (string $s): string {
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));

    return trim($s, '-') ?: 'respondent';
};
$datum = function (?string $iso): string {
    return $iso ? (new DateTimeImmutable($iso))->format('d-m-Y H:i') : '—';
};

/** Keuze van respondent $a voor optie $o in categorie $c: [keuze|null, afgeleid?] */
$keuzeVan = function (array $a, array $c, array $o): array {
    $scope = (array) ($a['scope'] ?? []);
    if (isset($scope[$o['id']])) {
        return [$scope[$o['id']], false];
    }
    $features = (array) ($a['features'] ?? []);
    if (isset($features[$c['id']])) {
        return [$features[$c['id']], true];
    }

    return [null, false];
};

$stopt = fn (array $a): bool => ($controle[$a['controle']['keuze'] ?? '']['gevolg'] ?? null) === 'stop_met_toelichting';

@mkdir($map . '/antwoorden', 0777, true);

// ---------- Per respondent ----------
$gebruikt  = [];
$geschreven = [];
foreach ($antwoorden as $a) {
    if ($a['status'] === 'open') {
        continue;
    }
    $basis = $id . '_' . $slug($a['respondent']);
    $naam  = $basis;
    for ($i = 2; isset($gebruikt[$naam]); $i++) {
        $naam = "{$basis}-{$i}";
    }
    $gebruikt[$naam] = true;

    $o   = [];
    $o[] = "# {$a['respondent']} — {$v['titel']}";
    $o[] = '';
    $o[] = "Vragenlijst `{$id}` · " . ($a['status'] === 'ingestuurd' ? 'ingestuurd op ' . $datum($a['ingevuld']) : '**nog bezig** (niet ingestuurd)');
    $o[] = '';
    $o[] = '## De omschrijving';
    $o[] = '';
    $o[] = "> {$v['zin']}";
    $o[] = '';
    $ck  = $a['controle']['keuze'] ?? null;
    $o[] = "**{$v['controle']['vraag']}** " . ($ck ? $controle[$ck]['tekst'] : '—');
    if (! empty($a['controle']['toelichting'])) {
        $o[] = '';
        $o[] = '> ' . str_replace("\n", "\n> ", trim($a['controle']['toelichting']));
    }

    if (! $stopt($a)) {
        $o[] = '';
        $o[] = '## Over de organisatie';
        $o[] = '';
        $o[] = '| Vraag | Antwoord |';
        $o[] = '|---|---|';
        $kader = (array) ($a['kader'] ?? []);
        foreach ($v['kader'] as $q) {
            $t   = array_column($q['opties'], 'tekst', 'id');
            $o[] = '| ' . $md($q['vraag']) . ' | ' . (isset($kader[$q['id']]) ? $md($t[$kader[$q['id']]] ?? '') : '—') . ' |';
        }

        $o[] = '';
        $o[] = '## Nu, Later of Niet';
        foreach ($v['categorieen'] as $c) {
            $per = ['nu' => [], 'later' => [], 'niet' => [], 'open' => []];
            foreach ($c['opties'] as $opt) {
                [$k, $afg] = $keuzeVan($a, $c, $opt);
                $per[$k ?? 'open'][] = $opt['tekst'] . ($afg ? ' *(via de feature)*' : '');
            }
            $o[] = '';
            $fk  = ((array) ($a['features'] ?? []))[$c['id']] ?? null;
            $o[] = "### {$c['titel']}" . ($fk ? " — onderwerp: {$keuzeTekst[$fk]}" : '');
            $o[] = '';
            $o[] = sprintf('Nu %d · Later %d · Niet %d', count($per['nu']), count($per['later']), count($per['niet'])) . ($per['open'] ? ' · open ' . count($per['open']) : '');
            foreach (['nu' => $keuzeTekst['nu'], 'later' => $keuzeTekst['later'], 'niet' => $keuzeTekst['niet'], 'open' => 'Niet beantwoord'] as $k => $kop) {
                if ($per[$k]) {
                    $o[] = '';
                    $o[] = "**{$kop}**";
                    foreach ($per[$k] as $t) {
                        $o[] = "- {$t}";
                    }
                }
            }
        }
    }

    if (isset($v['slot'])) {
        $o[] = '';
        $o[] = "## {$v['slot']['vraag']}";
        $o[] = '';
        $o[] = trim((string) $a['overig']) !== '' ? '> ' . str_replace("\n", "\n> ", trim($a['overig'])) : '*(niets ingevuld)*';
    }

    file_put_contents("{$map}/antwoorden/{$naam}.md", implode("\n", $o) . "\n");
    $geschreven[] = "antwoorden/{$naam}.md";
}

// ---------- Tellen ----------
$ingestuurd = array_values(array_filter($antwoorden, fn ($a) => $a['status'] === 'ingestuurd'));
$tellers    = array_values(array_filter($ingestuurd, fn ($a) => ! $stopt($a)));
$n          = count($tellers);
$bezig      = array_filter($antwoorden, fn ($a) => $a['status'] === 'bezig');
$open       = array_filter($antwoorden, fn ($a) => $a['status'] === 'open');

$opties = []; // per optie: categorie, tekst, tellingen, namen per keuze, voorstel, verdeeld
foreach ($v['categorieen'] as $c) {
    foreach ($c['opties'] as $opt) {
        $tel   = ['nu' => 0, 'later' => 0, 'niet' => 0];
        $namen = ['nu' => [], 'later' => [], 'niet' => []];
        $afgeleid = 0;
        foreach ($tellers as $a) {
            [$k, $afg] = $keuzeVan($a, $c, $opt);
            if ($k !== null && isset($tel[$k])) {
                $tel[$k]++;
                $namen[$k][] = $a['respondent'];
                $afgeleid += $afg ? 1 : 0;
            }
        }
        $max      = max($tel);
        $top      = array_keys($tel, $max, true);
        $voorstel = $max === 0 ? 'later' : (count($top) === 1 ? $top[0] : 'later');
        $stemmen  = array_sum($tel);
        $verdeeld = $stemmen > 1 && $max < (int) ceil(2 * $stemmen / 3);
        $opties[] = compact('c', 'opt', 'tel', 'namen', 'voorstel', 'verdeeld', 'afgeleid', 'stemmen');
    }
}

// ---------- scope-concept.md ----------
$s   = [];
$s[] = '# Scope — ' . ($e['project']['naam'] ?? $v['titel']);
$s[] = '';
$s[] = '| | |';
$s[] = '|---|---|';
$s[] = "| Vragenlijst | `{$id}` — " . $md($v['titel']) . ' |';
$s[] = '| Opgehaald | ' . $datum($e['geexporteerd']) . ' |';
$s[] = '| Ingestuurd | ' . count($ingestuurd) . ' van ' . count($antwoorden) . ' uitgenodigden'
    . ($ingestuurd ? ' (' . implode(', ', array_column($ingestuurd, 'respondent')) . ')' : '') . ' |';
if ($bezig) {
    $s[] = '| Nog bezig | ' . implode(', ', array_column($bezig, 'respondent')) . ' |';
}
if ($open) {
    $s[] = '| Niet begonnen | ' . implode(', ', array_column($open, 'respondent')) . ' |';
}
$s[] = '| Status | concept |';
$s[] = '';
$s[] = "> {$v['zin']}";
$s[] = '';
$s[] = 'Dit is een **voorstel**, gebaseerd op wat de meeste mensen kozen. De beslisser stelt vast wat MVP wordt.';
$s[] = '';
$s[] = '## Samenvatting';
$s[] = '';
$s[] = '<!-- CLAUDE: 3 tot 5 zinnen in gewone taal: wat de kern van de eerste versie is, wat naar later gaat, wat er buiten valt, en wat nog besproken moet worden. Geen eigen wensen toevoegen. -->';
$s[] = '';
$s[] = '## Klopt de omschrijving?';
$s[] = '';
foreach ($controle as $cid => $k) {
    $wie = array_values(array_filter($ingestuurd, fn ($a) => ($a['controle']['keuze'] ?? null) === $cid));
    $s[] = "- **{$k['tekst']}:** " . count($wie) . ($wie ? ' (' . implode(', ', array_column($wie, 'respondent')) . ')' : '');
    foreach ($wie as $a) {
        if (! empty($a['controle']['toelichting'])) {
            $s[] = "  - {$a['respondent']}: \"" . $md($a['controle']['toelichting']) . '"';
        }
    }
}
$s[] = '';
$s[] = '## Kaderfeiten';
$s[] = '';
$s[] = '| Vraag | Antwoord |';
$s[] = '|---|---|';
foreach ($v['kader'] as $q) {
    $tel = [];
    foreach ($tellers as $a) {
        $k = ((array) ($a['kader'] ?? []))[$q['id']] ?? null;
        if ($k !== null) {
            $tel[$k] = ($tel[$k] ?? 0) + 1;
        }
    }
    arsort($tel);
    $t     = array_column($q['opties'], 'tekst', 'id');
    $delen = [];
    foreach ($tel as $k => $aantal) {
        $delen[] = $md($t[$k] ?? $k) . ($n > 1 ? " ({$aantal})" : '');
    }
    $s[] = '| ' . $md($q['vraag']) . ' | ' . ($delen ? implode(' · ', $delen) : '—') . ' |';
}

$metFeatures = array_filter($tellers, fn ($a) => ! empty($a['features']));
if ($metFeatures) {
    $s[] = '';
    $s[] = '## Onderwerpen (eerste ronde)';
    $s[] = '';
    $s[] = 'Eerst koos iedereen per onderwerp. Alleen bij Nu zijn daarna de onderdelen gevraagd.';
    $s[] = '';
    $s[] = '| Onderwerp | Nu | Later | Niet | |';
    $s[] = '|---|---|---|---|---|';
    foreach ($v['categorieen'] as $c) {
        $t = ['nu' => 0, 'later' => 0, 'niet' => 0];
        foreach ($metFeatures as $a) {
            $k = ((array) $a['features'])[$c['id']] ?? null;
            if (isset($t[$k])) {
                $t[$k]++;
            }
        }
        $som  = array_sum($t);
        $s[]  = '| ' . $md($c['titel']) . " | {$t['nu']} | {$t['later']} | {$t['niet']} | "
            . ($som > 1 && max($t) < (int) ceil(2 * $som / 3) ? '⚠ verdeeld' : '') . ' |';
    }
}

$koppen = ['nu' => 'Voorstel MVP (Nu)', 'later' => 'Voorstel v2 (Later)', 'niet' => 'Voorstel buiten scope (Niet)'];
foreach ($koppen as $k => $kop) {
    $deze = array_filter($opties, fn ($x) => $x['voorstel'] === $k);
    $s[]  = '';
    $s[]  = "## {$kop} — " . count($deze) . ' opties';
    if (! $deze) {
        $s[] = '';
        $s[] = '*(geen)*';
        continue;
    }
    $huidig = null;
    foreach ($deze as $x) {
        if ($x['c']['id'] !== $huidig) {
            $huidig = $x['c']['id'];
            $s[]    = '';
            $s[]    = "### {$x['c']['titel']}";
            $s[]    = '';
            $s[]    = '| Optie | Nu | Later | Niet | |';
            $s[]    = '|---|---|---|---|---|';
        }
        $s[] = '| ' . $md($x['opt']['tekst']) . " | {$x['tel']['nu']} | {$x['tel']['later']} | {$x['tel']['niet']} | "
            . ($x['verdeeld'] ? '⚠ verdeeld' : '') . ($x['afgeleid'] ? ' (deels via feature)' : '') . ' |';
    }
}

$s[] = '';
$s[] = '## Om te bespreken';
$s[] = '';
$verdeeld = array_filter($opties, fn ($x) => $x['verdeeld']);
if ($verdeeld) {
    foreach ($verdeeld as $x) {
        $wie = [];
        foreach ($KEUZES as $k) {
            if ($x['namen'][$k]) {
                $wie[] = $keuzeTekst[$k] . ': ' . implode(', ', $x['namen'][$k]);
            }
        }
        $s[] = "- **{$x['opt']['tekst']}** ({$x['c']['titel']}) — " . implode(' · ', $wie);
    }
} else {
    $s[] = $n > 1 ? '*Geen verdeelde opties.*' : '*Met één respondent is er nog niets verdeeld.*';
}
$s[] = '';
$s[] = '<!-- CLAUDE: vul aan met wat opvalt: (1) een feature waarin de keuzes uiteenlopen, (2) opties die bijna niemand Nu vindt maar wel belangrijk lijken voor de rest van het kader, (3) kaderfeiten die botsen met het voorstel (bv. "één locatie" maar opties voor meerdere locaties op Nu), (4) iemand die afhaakte of "Bijna" koos. Alleen signaleren, niet beslissen. -->';

if (isset($v['slot'])) {
    $s[] = '';
    $s[] = '## Wat mensen toevoegden';
    $s[] = '';
    $iets = false;
    foreach ($ingestuurd as $a) {
        if (trim((string) $a['overig']) !== '') {
            $iets = true;
            $s[]  = "- **{$a['respondent']}:** \"" . $md($a['overig']) . '"';
        }
    }
    if (! $iets) {
        $s[] = '*(niets)*';
    }
    $s[] = '';
    $s[] = '<!-- CLAUDE: label elke inhoudelijke toevoeging als Feit (F-nn: hoe het nu werkt), Wens (W-nn: wat iemand wil) of Advies consultant (A-nn). Lege of nietszeggende antwoorden ("prima zo") niet labelen. Geef per Wens aan of hij al door een bestaande optie wordt gedekt. -->';
}

$s[] = '';
$s[] = '## Vaststelling door de beslisser';
$s[] = '';
$s[] = 'De beslisser kijkt het voorstel na, verschuift waar nodig opties tussen MVP, v2 en buiten scope, en tekent af.';
$s[] = '';
$s[] = '- Naam: ';
$s[] = '- Datum: ';
$s[] = '- [ ] Akkoord met de scope zoals hierboven';

file_put_contents("{$map}/scope-concept.md", implode("\n", $s) . "\n");

// Korte samenvatting voor Claude
$tel = array_count_values(array_column($opties, 'voorstel'));
echo "Vragenlijst {$id}: {$n} meetellende respondent(en), " . count($ingestuurd) . ' ingestuurd, ' . count($bezig) . ' bezig, ' . count($open) . " niet begonnen.\n";
echo 'Voorstel: Nu ' . ($tel['nu'] ?? 0) . ' · Later ' . ($tel['later'] ?? 0) . ' · Niet ' . ($tel['niet'] ?? 0) . ' · verdeeld ' . count($verdeeld) . "\n";
echo "Geschreven:\n  scope-concept.md\n";
foreach ($geschreven as $g) {
    echo "  {$g}\n";
}
