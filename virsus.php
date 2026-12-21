<?php
// Puslapio viršus: meniu pagal vartotojo rolę ir pranešimai
require_once __DIR__ . '/lib.php';
$v = vartotojas();
$meniu = [];
if ($v) {
    $meniu['zemelapis.php'] = 'Žemėlapis';
    $meniu['prenumeratos.php'] = 'Vėjo pranešimai';
    $meniu['ataskaitos.php'] = 'Ataskaitos';
    if (in_array($v['role'], ['moderatorius', 'administratorius'], true)) {
        $meniu['regionai.php'] = 'Regionai';
        $meniu['duomenys.php'] = 'Duomenų atnaujinimas';
    }
    if ($v['role'] === 'administratorius') {
        $meniu['vartotojai.php'] = 'Vartotojai';
        $meniu['laiskai.php'] = 'Laiškai';
        $meniu['nustatymai.php'] = 'Nustatymai';
    }
}
$dabartinis = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($antraste ?? 'Portalas buriuotojams') ?> – Portalas buriuotojams</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/leaflet.css">
    <link rel="stylesheet" href="assets/stilius.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark virsus">
    <div class="container">
        <a class="navbar-brand" href="index.php">⛵ Portalas buriuotojams</a>
        <ul class="navbar-nav me-auto flex-row flex-wrap">
            <?php foreach ($meniu as $failas => $pavadinimas): ?>
                <li class="nav-item">
                    <a class="nav-link px-2 <?= $dabartinis === $failas ? 'active' : '' ?>" href="<?= $failas ?>"><?= $pavadinimas ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($v): ?>
            <span class="navbar-text me-3">
                <a href="profilis.php" class="text-white"><?= e($v['vardas']) ?></a>
                (<?= ROLES[$v['role']] ?>)
            </span>
            <a class="btn btn-outline-light btn-sm" href="atsijungti.php">Atsijungti</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container my-4">
<?php foreach ($_SESSION['pranesimai'] ?? [] as $p): ?>
    <div class="alert alert-<?= $p['tipas'] ?>"><?= e($p['tekstas']) ?></div>
<?php endforeach; unset($_SESSION['pranesimai']); ?>
<?php if (!empty($klaidos)): ?>
    <div class="alert alert-danger">
        <strong>Operacijos įvykdyti nepavyko:</strong>
        <ul class="mb-0"><?php foreach ($klaidos as $k): ?><li><?= e($k) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>
