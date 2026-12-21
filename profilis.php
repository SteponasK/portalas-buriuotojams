<?php
// Savo vardo ir slaptažodžio keitimas (visi prisijungę vartotojai)
require_once __DIR__ . '/lib.php';
reikia_prisijungti();
$v = vartotojas();

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vardas = trim($_POST['vardas'] ?? '');
    $senas = $_POST['senas'] ?? '';
    $naujas = $_POST['naujas'] ?? '';

    if (mb_strlen($vardas) < 2 || mb_strlen($vardas) > 50) {
        $klaidos[] = 'Vardas turi būti nuo 2 iki 50 simbolių.';
    }
    if ($naujas !== '') {
        if (!password_verify($senas, $v['slaptazodis'])) {
            $klaidos[] = 'Neteisingas dabartinis slaptažodis.';
        }
        if (strlen($naujas) < 8) {   // TAISYMAS 6.7 SENA - užkomentuoti
        // if (strlen($naujas) < MIN_SLAPTAZODIS) {   // TAISYMAS 6.7 NAUJA - atkomentuoti
            $klaidos[] = 'Naujas slaptažodis turi būti bent 8 simbolių.';
        }
    }
    if (!$klaidos) {
        db()->prepare('UPDATE vartotojai SET vardas = ? WHERE id = ?')->execute([$vardas, $v['id']]);
        if ($naujas !== '') {
            db()->prepare('UPDATE vartotojai SET slaptazodis = ? WHERE id = ?')
                ->execute([password_hash($naujas, PASSWORD_DEFAULT), $v['id']]);
        }
        pranesimas('success', 'Profilio duomenys išsaugoti.');
        nukreipti('profilis.php');
    }
}

$antraste = 'Mano profilis';
require __DIR__ . '/virsus.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h1 class="h4">Mano profilis</h1>
                <p class="text-muted">El. paštas: <?= e($v['el_pastas']) ?>, rolė: <?= ROLES[$v['role']] ?></p>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="vardas">Vardas</label>
                        <input class="form-control" id="vardas" name="vardas" value="<?= laukas('vardas', $v['vardas']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="senas">Dabartinis slaptažodis (tik keičiant slaptažodį)</label>
                        <input class="form-control" type="password" id="senas" name="senas">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="naujas">Naujas slaptažodis</label>
                        <input class="form-control" type="password" id="naujas" name="naujas">
                    </div>
                    <button class="btn btn-primary">Išsaugoti</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/apacia.php'; ?>
