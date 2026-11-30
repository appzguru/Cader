<?php
use App\Libraries\Vragenlijst;

$opSlot    = $uitnodigingen !== [];
$labels    = ['open' => 'Nog niet geopend', 'bezig' => 'Bezig', 'ingestuurd' => 'Ingestuurd'];
$afgehaakt = static fn (array $a): bool => Vragenlijst::gevolg($v, $a['controle']['keuze'] ?? null) === 'stop_met_toelichting';
// Alleen wie iets heeft ingevuld, komt in het overzicht.
$actief = array_filter($uitnodigingen, static fn ($u) => $u['status'] !== 'open');
$letter = ['nu' => 'N', 'later' => 'L', 'niet' => 'X'];
$controleTekst = [];
foreach ($v['controle']['keuzes'] as $k) {
    $controleTekst[$k['id']] = $k['tekst'];
}
?>
<?= $this->extend('layouts/admin') ?>
<?= $this->section('titel') ?><?= esc($v['titel']) ?><?= $this->endSection() ?>
<?= $this->section('inhoud') ?>
<div class="kruimel">
    <a href="<?= site_url('admin') ?>">Projecten</a> › <a href="<?= site_url('admin/projecten/' . $project['uuid']) ?>"><?= esc($project['naam']) ?></a>
</div>
<div class="kop">
    <div>
        <h1><?= esc($v['titel']) ?></h1>
        <span class="zacht"><code><?= esc($v['id']) ?></code> · <?= count($v['kader']) ?> kadervragen · <?= count($v['categorieen']) ?> categorieën · <?= Vragenlijst::aantalOpties($v) ?> opties
        <?php if ($opSlot): ?> · <span class="label">Op slot</span><?php endif ?></span>
    </div>
    <div class="knoppen">
        <a class="knop licht" href="<?= site_url('admin/vragenlijsten/' . $rij['uuid'] . '/voorbeeld') ?>" target="_blank">Voorbeeld bekijken</a>
        <?php if (! $opSlot): ?><a class="knop licht" href="<?= site_url('admin/vragenlijsten/' . $rij['uuid'] . '/bewerken') ?>">Bewerken</a><?php endif ?>
        <form method="post" action="<?= site_url('admin/vragenlijsten/' . $rij['uuid'] . '/verwijderen') ?>" class="inline"
              data-bevestig="<?= esc('Vragenlijst "' . $v['titel'] . '" verwijderen, met ' . count($uitnodigingen) . ' uitnodiging(en) en alle antwoorden? Dit kan niet ongedaan worden gemaakt.', 'attr') ?>">
            <?= csrf_field() ?><button class="gevaar">Verwijderen</button>
        </form>
    </div>
</div>

<div class="kaart"><div class="zin" style="margin:0"><?= esc($v['zin']) ?></div></div>

<div class="kaart" id="uitnodigingen">
    <h2>Uitnodigingen</h2>
    <form method="post" action="<?= site_url('admin/vragenlijsten/' . $rij['uuid'] . '/uitnodigingen') ?>" style="margin-bottom:1.25rem">
        <?= csrf_field() ?>
        <label for="namen">Namen <span class="zacht" style="font-weight:400">(één per regel; iedereen krijgt een eigen link)</span></label>
        <div style="display:flex;gap:.5rem;align-items:flex-start;flex-wrap:wrap">
            <textarea id="namen" name="namen" style="min-height:4.5rem;flex:1;min-width:240px" placeholder="Henk&#10;Kees"></textarea>
            <button>Links maken</button>
        </div>
        <?php if (! $opSlot): ?><div class="hint">Na de eerste uitnodiging gaat de vragenlijst op slot. Aanpassen kan dan alleen nog als nieuwe vragenlijst.</div><?php endif ?>
    </form>

    <?php if ($uitnodigingen !== []): ?>
    <div class="tabel-scroll"><table>
        <thead><tr><th>Naam</th><th>Status</th><th>Link</th><th class="verberg-mobiel">Laatst opgeslagen</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($uitnodigingen as $u): $a = $antwoorden[$u['id']]; ?>
            <tr>
                <td>
                    <details>
                        <summary><b><?= esc($u['naam']) ?></b></summary>
                        <form method="post" action="<?= site_url('admin/uitnodigingen/' . $u['uuid'] . '/hernoemen') ?>" style="display:flex;gap:.3rem;margin-top:.4rem">
                            <?= csrf_field() ?>
                            <input type="text" name="naam" value="<?= esc($u['naam']) ?>" maxlength="150" style="padding:.3rem .5rem;min-width:8rem">
                            <button class="klein licht">Opslaan</button>
                        </form>
                    </details>
                </td>
                <td>
                    <span class="label <?= $u['status'] ?>"><?= $labels[$u['status']] ?? esc($u['status']) ?></span>
                    <?php if ($afgehaakt($a)): ?><span class="label afgehaakt">Omschrijving klopt niet</span><?php endif ?>
                </td>
                <td style="min-width:16rem">
                    <div class="link-veld">
                        <input type="text" readonly id="link-<?= $u['id'] ?>" value="<?= esc(site_url($u['token'])) ?>" onclick="this.select()">
                        <button type="button" class="klein licht" data-kopieer="link-<?= $u['id'] ?>">Kopieer</button>
                    </div>
                </td>
                <td class="zacht verberg-mobiel"><?= $u['opgeslagen'] ? date('d-m H:i', strtotime($u['opgeslagen'])) : '—' ?></td>
                <td>
                    <div class="knoppen" style="flex-wrap:nowrap">
                        <?php if ($u['status'] !== 'open'): ?><a class="knop klein licht" href="<?= site_url('admin/uitnodigingen/' . $u['uuid']) ?>">Antwoorden</a><?php endif ?>
                        <?php if ($u['status'] === 'ingestuurd'): ?>
                            <form method="post" action="<?= site_url('admin/uitnodigingen/' . $u['uuid'] . '/heropenen') ?>" class="inline"
                                  data-bevestig="<?= esc('Het formulier van ' . $u['naam'] . ' weer openzetten? De link werkt dan weer en de antwoorden kunnen worden aangepast.', 'attr') ?>">
                                <?= csrf_field() ?><button class="klein licht">Heropenen</button>
                            </form>
                        <?php endif ?>
                        <form method="post" action="<?= site_url('admin/uitnodigingen/' . $u['uuid'] . '/verwijderen') ?>" class="inline"
                              data-bevestig="<?= esc('Uitnodiging van ' . $u['naam'] . ' verwijderen, met de antwoorden? De link werkt daarna niet meer.', 'attr') ?>">
                            <?= csrf_field() ?><button class="klein gevaar" title="Verwijderen">✕</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
    <?php endif ?>
</div>

<?php if ($actief !== []): ?>
<div class="kaart">
    <h2>Klopt de omschrijving?</h2>
    <table>
        <?php foreach ($actief as $u): $a = $antwoorden[$u['id']]; ?>
            <tr>
                <td style="width:12rem"><b><?= esc($u['naam']) ?></b></td>
                <td style="width:6rem"><?= isset($a['controle']['keuze']) ? esc($controleTekst[$a['controle']['keuze']] ?? $a['controle']['keuze']) : '<span class="zacht">—</span>' ?></td>
                <td><?= esc($a['controle']['toelichting'] ?? '') ?></td>
            </tr>
        <?php endforeach ?>
    </table>
</div>

<div class="kaart">
    <h2>Over de organisatie</h2>
    <div class="tabel-scroll"><table>
        <thead><tr><th>Vraag</th><?php foreach ($actief as $u): ?><th><?= esc($u['naam']) ?></th><?php endforeach ?></tr></thead>
        <tbody>
        <?php foreach ($v['kader'] as $vraag):
            $tekst = array_column($vraag['opties'], 'tekst', 'id'); ?>
            <tr>
                <td><?= esc($vraag['vraag']) ?></td>
                <?php foreach ($actief as $u): $k = ((array) $antwoorden[$u['id']]['kader'])[$vraag['id']] ?? null; ?>
                    <td><?= $k ? esc($tekst[$k] ?? $k) : '<span class="zacht">—</span>' ?></td>
                <?php endforeach ?>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</div>

<div class="kaart">
    <h2>Nu, Later of Niet</h2>
    <p class="zacht">Vetgedrukt per onderwerp de eerste ronde, daaronder de onderdelen. Wie een onderwerp op Later of Niet zette, kreeg de onderdelen niet te zien: die keuze staat er vaag bij en telt mee. Rechts de telling: <span class="stip nu">N</span> nu, <span class="stip later">L</span> later, <span class="stip niet">X</span> niet.</p>
    <div class="tabel-scroll"><table class="matrix">
        <thead><tr><th>Optie</th><?php foreach ($actief as $u): ?><th class="resp"><?= esc($u['naam']) ?></th><?php endforeach ?><th>Telling</th></tr></thead>
        <tbody>
        <?php foreach ($v['categorieen'] as $cat): ?>
            <?php $tel = ['nu' => 0, 'later' => 0, 'niet' => 0]; ?>
            <tr class="cat">
                <td><?= esc($cat['titel']) ?></td>
                <?php foreach ($actief as $u):
                    $w = ((array) $antwoorden[$u['id']]['features'])[$cat['id']] ?? null;
                    if ($w) { $tel[$w]++; } ?>
                    <td class="cel"><?= $w ? '<span class="stip ' . $w . '">' . $letter[$w] . '</span>' : '' ?></td>
                <?php endforeach ?>
                <td class="telling"><span class="stip nu"><?= $tel['nu'] ?></span> <span class="stip later"><?= $tel['later'] ?></span> <span class="stip niet"><?= $tel['niet'] ?></span></td>
            </tr>
            <?php foreach ($cat['opties'] as $o):
                $tel = ['nu' => 0, 'later' => 0, 'niet' => 0]; ?>
                <tr>
                    <td><?= esc($o['tekst']) ?></td>
                    <?php foreach ($actief as $u):
                        $w   = ((array) $antwoorden[$u['id']]['scope'])[$o['id']] ?? null;
                        $f   = ((array) $antwoorden[$u['id']]['features'])[$cat['id']] ?? null;
                        $afg = $w === null && $f !== null && $f !== 'nu';
                        $w ??= $afg ? $f : null;
                        if ($w) { $tel[$w]++; } ?>
                        <td class="cel"><?= $w ? '<span class="stip ' . $w . ($afg ? ' afgeleid' : '') . '"' . ($afg ? ' title="Via het onderwerp"' : '') . '>' . $letter[$w] . '</span>' : '<span class="stip leeg">·</span>' ?></td>
                    <?php endforeach ?>
                    <td class="telling"><span class="stip nu"><?= $tel['nu'] ?></span> <span class="stip later"><?= $tel['later'] ?></span> <span class="stip niet"><?= $tel['niet'] ?></span></td>
                </tr>
            <?php endforeach ?>
        <?php endforeach ?>
        </tbody>
    </table></div>
</div>

<?php if (isset($v['slot'])): ?>
<div class="kaart">
    <h2><?= esc($v['slot']['vraag']) ?></h2>
    <?php $iets = false; foreach ($actief as $u): $t = $antwoorden[$u['id']]['overig']; if ($t === '') { continue; } $iets = true; ?>
        <p><b><?= esc($u['naam']) ?>:</b><br><?= nl2br(esc($t)) ?></p>
    <?php endforeach ?>
    <?php if (! $iets): ?><p class="zacht" style="margin:0">Nog niets ingevuld.</p><?php endif ?>
</div>
<?php endif ?>
<?php endif ?>
<?= $this->endSection() ?>
