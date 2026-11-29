<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?>Projecten<?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kop">
    <h1>Projecten</h1>
    <a class="knop" href="<?= site_url('admin/projecten/nieuw') ?>">+ Nieuw project</a>
</div>
<div class="kaart">
<?php if ($projecten === []): ?>
    <p class="zacht" style="margin:0">Nog geen projecten. Begin met <a href="<?= site_url('admin/projecten/nieuw') ?>">een nieuw project</a>.</p>
<?php else: ?>
    <div class="tabel-scroll"><table>
        <thead><tr><th>Id</th><th>Project</th><th class="getal">Vragenlijsten</th><th class="getal">Ingestuurd</th><th class="verberg-mobiel">Laatst gewijzigd</th></tr></thead>
        <tbody>
        <?php foreach ($projecten as $p): ?>
            <tr>
                <td class="zacht"><?= $p['id'] ?></td>
                <td><a href="<?= site_url('admin/projecten/' . $p['id']) ?>"><b><?= esc($p['naam']) ?></b></a></td>
                <td class="getal"><?= (int) $p['lijsten'] ?></td>
                <td class="getal"><?= (int) $p['ingestuurd'] ?> / <?= (int) $p['uitgenodigd'] ?></td>
                <td class="zacht verberg-mobiel"><?= date('d-m-Y H:i', strtotime($p['gewijzigd'])) ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
<?php endif ?>
</div>
<?= $this->endSection() ?>
