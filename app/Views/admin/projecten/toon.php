<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?><?= esc($project['naam']) ?><?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel"><a href="<?= site_url('admin') ?>">Projecten</a></div>
<div class="kop">
    <div>
        <h1><?= esc($project['naam']) ?></h1>
        <span class="zacht">Aangemaakt op <?= date('d-m-Y', strtotime($project['aangemaakt'])) ?></span>
    </div>
    <div class="knoppen">
        <a class="knop licht" href="<?= site_url('admin/projecten/' . $project['uuid'] . '/export') ?>">Download JSON</a>
        <a class="knop licht" href="<?= site_url('admin/projecten/' . $project['uuid'] . '/bewerken') ?>">Bewerken</a>
        <form method="post" action="<?= site_url('admin/projecten/' . $project['uuid'] . '/verwijderen') ?>" class="inline"
              data-bevestig="<?= esc('Project "' . $project['naam'] . '" verwijderen, met alle vragenlijsten, uitnodigingen en antwoorden? Dit kan niet ongedaan worden gemaakt.', 'attr') ?>">
            <?= csrf_field() ?><button class="gevaar">Verwijderen</button>
        </form>
    </div>
</div>
<?php if ($project['omschrijving']): ?><div class="kaart"><?= nl2br(esc($project['omschrijving'])) ?></div><?php endif ?>

<div class="kaart">
    <div class="kop" style="margin-bottom:.75rem">
        <h2 style="margin:0">Vragenlijsten</h2>
        <a class="knop" href="<?= site_url('admin/projecten/' . $project['uuid'] . '/vragenlijsten/nieuw') ?>">+ Vragenlijst toevoegen</a>
    </div>
    <?php if ($lijsten === []): ?>
        <p class="zacht" style="margin:0">Nog geen vragenlijst. Laat de skill <code>vragenlijst.json</code> maken en voeg hem hier toe.</p>
    <?php else: ?>
        <div class="tabel-scroll"><table>
            <thead><tr><th>Vragenlijst</th><th>Id (voor de skill)</th><th class="getal">Uitgenodigd</th><th class="getal">Bezig</th><th class="getal">Ingestuurd</th></tr></thead>
            <tbody>
            <?php foreach ($lijsten as $l): ?>
                <tr>
                    <td><a href="<?= site_url('admin/vragenlijsten/' . $l['uuid']) ?>"><b><?= esc($l['titel']) ?></b></a></td>
                    <td><code><?= esc($l['sleutel']) ?></code></td>
                    <td class="getal"><?= (int) $l['uitgenodigd'] ?></td>
                    <td class="getal"><?= (int) $l['bezig'] ?></td>
                    <td class="getal"><?= (int) $l['ingestuurd'] ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
