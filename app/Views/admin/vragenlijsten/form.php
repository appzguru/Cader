<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?><?= $lijst ? 'Vragenlijst bewerken' : 'Vragenlijst toevoegen' ?><?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel">
    <a href="<?= site_url('admin') ?>">Projecten</a> › <a href="<?= site_url('admin/projecten/' . $project['uuid']) ?>"><?= esc($project['naam']) ?></a>
    <?php if ($lijst): ?> › <a href="<?= site_url('admin/vragenlijsten/' . $lijst['uuid']) ?>"><?= esc($lijst['titel']) ?></a><?php endif ?>
</div>
<h1><?= $lijst ? 'Vragenlijst bewerken' : 'Vragenlijst toevoegen' ?></h1>

<?php if ($fouten !== []): ?>
    <div class="melding fout">
        <b>De vragenlijst is niet opgeslagen.</b>
        <ul><?php foreach ($fouten as $f): ?><li><?= esc($f) ?></li><?php endforeach ?></ul>
    </div>
<?php endif ?>

<div class="kaart">
    <form method="post" enctype="multipart/form-data" action="<?= site_url($lijst ? 'admin/vragenlijsten/' . $lijst['uuid'] : 'admin/projecten/' . $project['uuid'] . '/vragenlijsten') ?>">
        <?= csrf_field() ?>
        <div class="veld">
            <label for="bestand">Bestand uploaden</label>
            <input type="file" id="bestand" name="bestand" accept=".json,application/json">
            <div class="hint">Een gekozen bestand gaat voor op de geplakte tekst.</div>
        </div>
        <div class="veld">
            <label for="json">Of plak de JSON</label>
            <textarea class="code" id="json" name="json" spellcheck="false" placeholder='{ "schema": "scope-vragenlijst/1", ... }'><?= esc($json) ?></textarea>
            <div class="hint">Formaat: <code>scope-vragenlijst/1</code>, zie <code>docs/contract.md</code>. Cader controleert de lijst voordat hij wordt opgeslagen.</div>
        </div>
        <div class="knoppen">
            <button>Controleren en opslaan</button>
            <a class="knop licht" href="<?= site_url($lijst ? 'admin/vragenlijsten/' . $lijst['uuid'] : 'admin/projecten/' . $project['uuid']) ?>">Annuleren</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
