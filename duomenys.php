<?php
// Orų duomenų atnaujinimas rankiniu būdu ir atnaujinimų žurnalas (moderatorius ir administratorius)
require_once __DIR__ . '/orai.php';
reikia_roles(['moderatorius', 'administratorius']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$regionu, $irasu, $klaida, $laisku] = atnaujinti_orus();
    if ($regionu > 0) {
        pranesimas('success', "Duomenys atnaujinti: regionų – $regionu, orų įrašų – $irasu, išsiųsta pranešimų – $laisku.");
    }
    if ($regionu === 0 && $klaida === '') {
        pranesimas('warning', 'Nėra nė vieno regiono, todėl atnaujinti nėra ko. Pirmiausia sukurkite regioną.');
    }
    if ($klaida !== '') {
        pranesimas('danger', 'Atnaujinant įvyko klaidų: ' . $klaida . '. Patikrinkite interneto ryšį ir vietovių kodus.');
    }
    nukreipti('duomenys.php');
}

$zurnalas = db()->query('SELECT * FROM atnaujinimai ORDER BY id DESC LIMIT 20')->fetchAll();
$kiekis = db()->query('SELECT COUNT(*) AS irasu, MIN(laikas) AS nuo, MAX(laikas) AS iki FROM orai')->fetch();

$antraste = 'Duomenų atnaujinimas';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Orų duomenų atnaujinimas</h1>
<p class="text-muted">Sistema duomenis iš api.meteo.lt paima automatiškai kas valandą. Čia juos galima atnaujinti iš karto.</p>

<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            Duomenų bazėje yra <strong><?= $kiekis['irasu'] ?></strong> orų įrašų
            <?php if ($kiekis['irasu']): ?>
                (nuo <?= e(substr($kiekis['nuo'], 0, 16)) ?> iki <?= e(substr($kiekis['iki'], 0, 16)) ?>)
            <?php endif; ?>
        </div>
        <form method="post"><button class="btn btn-primary">Atnaujinti dabar</button></form>
    </div>
</div>

<h2 class="h5">Paskutiniai atnaujinimai</h2>
<table class="table table-striped table-sm bg-white">
    <thead><tr><th>Laikas</th><th>Regionų</th><th>Įrašų</th><th>Rezultatas</th></tr></thead>
    <tbody>
    <?php foreach ($zurnalas as $z): ?>
        <tr>
            <td><?= e(substr($z['laikas'], 0, 16)) ?></td>
            <td><?= $z['regionu'] ?></td>
            <td><?= $z['irasu'] ?></td>
            <td><?= $z['klaida'] === '' ? '<span class="text-success">Sėkmingai</span>' : '<span class="text-danger">' . e($z['klaida']) . '</span>' ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$zurnalas): ?>
        <tr><td colspan="4" class="text-muted">Atnaujinimų dar nebuvo.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/apacia.php'; ?>
