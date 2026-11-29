<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Inloggen · Cader</title>
    <link rel="stylesheet" href="<?= base_url('css/cader.css') ?>?v=1">
</head>
<body>
<main class="binnen" style="max-width:420px;padding-top:12vh">
    <div style="text-align:center;margin-bottom:1.5rem">
        <span class="merk"><b>C<span>a</span>der</b><small>Compleet Anders Denken, Eensgezind Resultaat</small></span>
    </div>
    <div class="kaart">
        <?php if ($fout): ?><div class="melding fout"><?= esc($fout) ?></div><?php endif ?>
        <form method="post" action="<?= site_url('admin/login') ?>">
            <?= csrf_field() ?>
            <div class="veld"><label for="email">E-mail</label><input type="email" id="email" name="email" autocomplete="username" required autofocus></div>
            <div class="veld"><label for="wachtwoord">Wachtwoord</label><input type="password" id="wachtwoord" name="wachtwoord" autocomplete="current-password" required></div>
            <button style="width:100%">Inloggen</button>
        </form>
    </div>
</main>
</body>
</html>
