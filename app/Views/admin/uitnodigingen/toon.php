<?php
$kader = (array) $a['kader'];
$scope = (array) $a['scope'];
$features = (array) $a['features'];
$keuzeTekst = array_column($v['keuzes'], 'tekst', 'id');
$controleTekst = array_column($v['controle']['keuzes'], 'tekst', 'id');
?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?><?= esc($u['naam']) ?><?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel">
    <a href="<?= site_url('admin') ?>">Projecten</a> ›
    <a href="<?= site_url('admin/projecten/' . $project['uuid']) ?>"><?= esc($project['naam']) ?></a> ›
    <a href="<?= site_url('admin/vragenlijsten/' . $rij['uuid']) ?>#uitnodigingen"><?= esc($v['titel']) ?></a>
</div>
<div class="kop">
    <div>
        <h1><?= esc($u['naam']) ?></h1>
        <span class="zacht">
            <?= $u['status'] === 'ingestuurd' ? 'Ingestuurd op ' . date('d-m-Y H:i', strtotime($u['ingestuurd'])) : ($u['status'] === 'bezig' ? 'Nog bezig, laatst opgeslagen ' . date('d-m-Y H:i', strtotime($u['opgeslagen'])) : 'Nog niet geopend') ?>
        </span>
    </div>
</div>

<div class="kaart">
    <h2><?= esc($v['controle']['vraag']) ?></h2>
    <p><b><?= $a['controle'] ? esc($controleTekst[$a['controle']['keuze']] ?? $a['controle']['keuze']) : '—' ?></b></p>
    <?php if ($a['controle']['toelichting'] ?? null): ?><p><?= nl2br(esc($a['controle']['toelichting'])) ?></p><?php endif ?>
</div>

<?php if ($kader !== [] || $features !== [] || $scope !== []): ?>
<div class="kaart">
    <h2>Over de organisatie</h2>
    <table>
        <?php foreach ($v['kader'] as $vraag): $t = array_column($vraag['opties'], 'tekst', 'id'); ?>
            <tr><td><?= esc($vraag['vraag']) ?></td><td><b><?= isset($kader[$vraag['id']]) ? esc($t[$kader[$vraag['id']]] ?? '') : '—' ?></b></td></tr>
        <?php endforeach ?>
    </table>
</div>

<?php foreach ($v['categorieen'] as $cat): ?>
<div class="kaart">
    <?php $f = $features[$cat['id']] ?? null; ?>
    <h2><?= esc($cat['titel']) ?>
        <?php if ($f): ?><span class="stip <?= $f ?>" style="vertical-align:middle"><?= esc($keuzeTekst[$f]) ?></span><?php endif ?></h2>
    <?php if ($features !== [] && $f !== 'nu'): ?>
    <p class="zacht" style="margin:0"><?= $f ? 'Onderdelen niet gevraagd: het onderwerp staat op ' . esc($keuzeTekst[$f]) . '.' : 'Nog niet gekozen.' ?></p>
    <?php else: ?>
    <table>
        <?php foreach ($cat['opties'] as $o): $w = $scope[$o['id']] ?? null; ?>
            <tr>
                <td><?= esc($o['tekst']) ?></td>
                <td style="width:6rem"><?= $w ? '<span class="stip ' . $w . '">' . esc($keuzeTekst[$w]) . '</span>' : '<span class="zacht">—</span>' ?></td>
            </tr>
        <?php endforeach ?>
    </table>
    <?php endif ?>
</div>
<?php endforeach ?>
<?php endif ?>

<?php if (isset($v['slot']) && $a['overig'] !== ''): ?>
<div class="kaart">
    <h2><?= esc($v['slot']['vraag']) ?></h2>
    <p style="margin:0"><?= nl2br(esc($a['overig'])) ?></p>
</div>
<?php endif ?>
<?= $this->endSection() ?>
