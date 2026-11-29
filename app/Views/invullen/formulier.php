<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title><?= esc($v['titel']) ?> · Cader</title>
    <link rel="stylesheet" href="<?= base_url('css/cader.css') ?>?v=1">
</head>
<body>
<?php if ($voorbeeld): ?><div class="voorbeeld-balk">Voorbeeld — zo ziet de respondent het. Er wordt niets opgeslagen.</div><?php endif ?>
<div class="invul">
    <header>
        <span class="merk"><b>C<span>a</span>der</b><small>Compleet Anders Denken, Eensgezind Resultaat</small></span>
        <div class="wie">Ingevuld door<br><b><?= esc($naam) ?></b></div>
    </header>
    <nav class="voortgang" id="voortgang" aria-label="Voortgang"></nav>
    <div id="stappen"></div>
    <noscript><div class="melding fout">Zet JavaScript aan om de vragenlijst in te vullen.</div></noscript>
</div>
<div class="onderbalk">
    <div class="binnen">
        <button type="button" class="licht" id="vorige">Vorige</button>
        <div class="status" id="status"></div>
        <button type="button" id="volgende">Volgende</button>
    </div>
</div>
<script>
window.CADER = <?= json_encode([
    'v'          => $v,
    'naam'       => $naam,
    'antwoorden' => $antwoorden,
    'voorbeeld'  => $voorbeeld,
    'opslaan'    => $token ? site_url($token . '/opslaan') : null,
    'insturen'   => $token ? site_url($token . '/insturen') : null,
    'csrf'       => ['header' => config('Security')->headerName, 'hash' => csrf_hash()],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="<?= base_url('js/invullen.js') ?>?v=1"></script>
</body>
</html>
