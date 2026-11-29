<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?><?= $project ? 'Project bewerken' : 'Nieuw project' ?><?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel">
    <a href="<?= site_url('admin') ?>">Projecten</a>
    <?php if ($project): ?> › <a href="<?= site_url('admin/projecten/' . $project['uuid']) ?>"><?= esc($project['naam']) ?></a><?php endif ?>
</div>
<h1><?= $project ? 'Project bewerken' : 'Nieuw project' ?></h1>
<div class="kaart" style="max-width:640px">
    <form method="post" action="<?= site_url($project ? 'admin/projecten/' . $project['uuid'] : 'admin/projecten') ?>">
        <?= csrf_field() ?>
        <div class="veld">
            <label for="naam">Naam</label>
            <input type="text" id="naam" name="naam" maxlength="150" required autofocus value="<?= esc(old('naam', $project['naam'] ?? '')) ?>" placeholder="bv. Roosterapp De Linde">
        </div>
        <div class="veld">
            <label for="omschrijving">Notitie <span class="zacht" style="font-weight:400">(optioneel, alleen voor jou)</span></label>
            <textarea id="omschrijving" name="omschrijving"><?= esc(old('omschrijving', $project['omschrijving'] ?? '')) ?></textarea>
        </div>
        <div class="knoppen">
            <button><?= $project ? 'Opslaan' : 'Project aanmaken' ?></button>
            <a class="knop licht" href="<?= site_url($project ? 'admin/projecten/' . $project['uuid'] : 'admin') ?>">Annuleren</a>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
