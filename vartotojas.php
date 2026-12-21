<?php
// Vartotojo kūrimas ir redagavimas (tik administratorius)
require_once __DIR__ . '/lib.php';
reikia_roles(['administratorius']);

$id = (int)($_GET['id'] ?? 0);
$redaguojamas = null;
if ($id) {
    $u = db()->prepare('SELECT * FROM vartotojai WHERE id = ?');
    $u->execute([$id]);
    $redaguojamas = $u->fetch();
    if (!$redaguojamas) {
        pranesimas('danger', 'Toks vartotojas nerastas.');
        nukreipti('vartotojai.php');
    }
}

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vardas = trim($_POST['vardas'] ?? '');
    $pastas = trim($_POST['el_pastas'] ?? '');
    $role = $_POST['role'] ?? '';
    $slapt = $_POST['slaptazodis'] ?? '';

    if (mb_strlen($vardas) < 2 || mb_strlen($vardas) > 50) {
        $klaidos[] = 'Vardas turi būti nuo 2 iki 50 simbolių.';
    }
    if (!filter_var($pastas, FILTER_VALIDATE_EMAIL) || strlen($pastas) > 100) {
        $klaidos[] = 'Neteisingas el. pašto adresas (ne ilgesnis kaip 100 simbolių).';
    }
    if (!isset(ROLES[$role])) {
        $klaidos[] = 'Pasirinkite rolę.';
    }
    if ($redaguojamas && $redaguojamas['id'] == vartotojas()['id'] && $role !== 'administratorius') {
        $klaidos[] = 'Savo administratoriaus rolės pakeisti negalima.';
    }
    // kuriant slaptažodis privalomas, redaguojant - tik jei norima jį pakeisti
    if ((!$redaguojamas || $slapt !== '') && strlen($slapt) < 8) {   // TAISYMAS 6.7 SENA - užkomentuoti
    // if ((!$redaguojamas || $slapt !== '') && strlen($slapt) < MIN_SLAPTAZODIS) {   // TAISYMAS 6.7 NAUJA - atkomentuoti
        $klaidos[] = 'Slaptažodis turi būti bent 8 simbolių.';
    }
    if (!$klaidos) {
        $u = db()->prepare('SELECT id FROM vartotojai WHERE el_pastas = ? AND id <> ?');
        $u->execute([$pastas, $id]);
        if ($u->fetch()) {
            $klaidos[] = 'Vartotojas su tokiu el. paštu jau yra.';
        }
    }

    if (!$klaidos) {
        if ($redaguojamas) {
            db()->prepare('UPDATE vartotojai SET vardas = ?, el_pastas = ?, role = ? WHERE id = ?')
                ->execute([$vardas, $pastas, $role, $id]);
            if ($slapt !== '') {
                db()->prepare('UPDATE vartotojai SET slaptazodis = ? WHERE id = ?')
                    ->execute([password_hash($slapt, PASSWORD_DEFAULT), $id]);
            }
            pranesimas('success', 'Vartotojo duomenys atnaujinti.');
        } else {
            // administratoriaus sukurtas vartotojas iškart patvirtintas
            db()->prepare('INSERT INTO vartotojai (vardas, el_pastas, slaptazodis, role, patvirtintas, sukurta) VALUES (?, ?, ?, ?, 1, ?)')
                ->execute([$vardas, $pastas, password_hash($slapt, PASSWORD_DEFAULT), $role, date('Y-m-d H:i:s')]);
            pranesimas('success', 'Vartotojas sukurtas.');
        }
        nukreipti('vartotojai.php');
    }
}

$antraste = $redaguojamas ? 'Vartotojo redagavimas' : 'Naujas vartotojas';
require __DIR__ . '/virsus.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h1 class="h4"><?= $antraste ?></h1>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="vardas">Vardas</label>
                        <input class="form-control" id="vardas" name="vardas" value="<?= laukas('vardas', $redaguojamas['vardas'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="el_pastas">El. paštas</label>
                        <input class="form-control" type="email" id="el_pastas" name="el_pastas" value="<?= laukas('el_pastas', $redaguojamas['el_pastas'] ?? '') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="role">Rolė</label>
                        <select class="form-select" id="role" name="role">
                            <?php $pasirinkta = $_POST['role'] ?? $redaguojamas['role'] ?? 'vartotojas'; ?>
                            <?php foreach (ROLES as $kodas => $pav): ?>
                                <option value="<?= $kodas ?>" <?= $pasirinkta === $kodas ? 'selected' : '' ?>><?= $pav ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slaptazodis">
                            <?= $redaguojamas ? 'Naujas slaptažodis (palikite tuščią, jei nekeičiate)' : 'Slaptažodis (bent 8 simboliai)' ?>
                        </label>
                        <input class="form-control" type="password" id="slaptazodis" name="slaptazodis">
                    </div>
                    <button class="btn btn-primary">Išsaugoti</button>
                    <a class="btn btn-link" href="vartotojai.php">Atšaukti</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/apacia.php'; ?>
