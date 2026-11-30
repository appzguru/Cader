<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= $this->renderSection('titel') ?> · Cader</title>
    <link rel="stylesheet" href="<?= base_url('css/cader.css') ?>?v=2">
</head>
<body>
<div class="balk">
    <div class="binnen">
        <a class="merk" href="<?= site_url('admin') ?>"><b>C<span>a</span>der</b><small>Compleet Anders Denken, Eensgezind Resultaat</small></a>
        <form method="post" action="<?= site_url('admin/uitloggen') ?>" class="inline">
            <?= csrf_field() ?>
            <button class="licht klein">Uitloggen</button>
        </form>
    </div>
</div>
<main class="binnen">
    <?php $m = session()->getFlashdata('melding'); if ($m): ?>
        <div class="melding <?= $m['soort'] === 'fout' ? 'fout' : '' ?>"><?= esc($m['tekst']) ?></div>
    <?php endif ?>
    <?= $this->renderSection('inhoud') ?>
</main>
<script>
// Kopieerknoppen voor links
document.addEventListener('click', async (e) => {
    const k = e.target.closest('[data-kopieer]');
    if (!k) return;
    const veld = document.getElementById(k.dataset.kopieer);
    try { await navigator.clipboard.writeText(veld.value); } catch { veld.select(); document.execCommand('copy'); }
    const oud = k.textContent;
    k.textContent = 'Gekopieerd';
    setTimeout(() => { k.textContent = oud; }, 1500);
});
// Bevestigen bij verwijderen
document.addEventListener('submit', (e) => {
    const t = e.target.dataset.bevestig;
    if (t && !confirm(t)) e.preventDefault();
});
</script>
</body>
</html>
