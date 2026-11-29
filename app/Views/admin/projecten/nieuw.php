<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?>Nieuw project<?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel"><a href="<?= site_url('admin') ?>">Projecten</a></div>
<h1>Nieuw project</h1>
<p class="zacht">Upload of plak de <code>vragenlijst.json</code> die de skill maakte. De naam en omschrijving van het project komen uit de JSON.</p>

<?php if ($fouten !== []): ?>
    <div class="melding fout">
        <b>Het project is niet aangemaakt.</b>
        <ul><?php foreach ($fouten as $f): ?><li><?= esc($f) ?></li><?php endforeach ?></ul>
    </div>
<?php endif ?>

<div class="kaart">
    <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/projecten') ?>">
        <?= csrf_field() ?>
        <div class="veld">
            <label for="bestand">Bestand uploaden</label>
            <input type="file" id="bestand" name="bestand" accept=".json,application/json">
            <div class="hint">Een gekozen bestand gaat voor op de geplakte tekst.</div>
        </div>
        <div class="veld">
            <label for="json">Of plak de JSON</label>
            <textarea class="code" id="json" name="json" spellcheck="false" placeholder='{ "schema": "scope-vragenlijst/1", ... }'><?= esc($json) ?></textarea>
            <div class="hint">Formaat: <code>scope-vragenlijst/1</code>, zie <code>docs/contract.md</code>. Cader controleert de lijst voordat het project wordt aangemaakt.</div>
        </div>

        <details style="margin-bottom:1rem">
            <summary class="zacht">Of begin met een leeg project, zonder vragenlijst</summary>
            <div class="veld" style="margin-top:.75rem;max-width:480px">
                <label for="naam">Naam</label>
                <input type="text" id="naam" name="naam" maxlength="150" placeholder="bv. Roosterapp De Linde">
                <div class="hint">Wordt alleen gebruikt als er geen JSON is.</div>
            </div>
        </details>

        <div class="knoppen">
            <button>Project aanmaken</button>
            <a class="knop licht" href="<?= site_url('admin') ?>">Annuleren</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
