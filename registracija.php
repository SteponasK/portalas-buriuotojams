<?php
// Naujo vartotojo registracija. Paskyra aktyvuojama paspaudus unikalią nuorodą iš el. laiško.
require_once __DIR__ . '/pastas.php';

if (vartotojas()) {
    nukreipti('zemelapis.php');
}

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vardas = trim($_POST['vardas'] ?? '');
    $pastas = trim($_POST['el_pastas'] ?? '');
    $slapt = $_POST['slaptazodis'] ?? '';
    $slapt2 = $_POST['slaptazodis2'] ?? '';

    if (mb_strlen($vardas) < 2 || mb_strlen($vardas) > 50) {
        $klaidos[] = 'Vardas turi būti nuo 2 iki 50 simbolių.';
    }
    if (!filter_var($pastas, FILTER_VALIDATE_EMAIL) || strlen($pastas) > 100) {
        $klaidos[] = 'Neteisingas el. pašto adresas (ne ilgesnis kaip 100 simbolių).';
    }
    if (strlen($slapt) < 8) {   // TAISYMAS 6.7 SENA - užkomentuoti
    // if (strlen($slapt) < MIN_SLAPTAZODIS) {   // TAISYMAS 6.7 NAUJA - atkomentuoti
        $klaidos[] = 'Slaptažodis turi būti bent 8 simbolių.';
    }
    if ($slapt !== $slapt2) {
        $klaidos[] = 'Slaptažodžiai nesutampa.';
    }
    if (!$klaidos) {
        $u = db()->prepare('SELECT id FROM vartotojai WHERE el_pastas = ?');
        $u->execute([$pastas]);
        if ($u->fetch()) {
            $klaidos[] = 'Vartotojas su tokiu el. paštu jau užregistruotas.';
        }
    }

    if (!$klaidos) {
        $kodas = bin2hex(random_bytes(16));   // unikalus patvirtinimo kodas
        db()->prepare('INSERT INTO vartotojai (vardas, el_pastas, slaptazodis, role, patvirtintas, patvirtinimo_kodas, sukurta)
                       VALUES (?, ?, ?, ?, 0, ?, ?)')
            ->execute([$vardas, $pastas, password_hash($slapt, PASSWORD_DEFAULT), 'vartotojas', $kodas, date('Y-m-d H:i:s')]);

        $nuoroda = bazinis_url() . '/patvirtinti.php?kodas=' . $kodas;
        siusti_laiska($pastas, 'Registracijos patvirtinimas',
            "Sveiki, $vardas,\n\nnorėdami patvirtinti registraciją portale buriuotojams, atidarykite šią nuorodą:\n$nuoroda\n\nPortalas buriuotojams");

        pranesimas('success', 'Registracija sėkminga. Patvirtinimo nuoroda išsiųsta adresu ' . $pastas . '. Prisijungti galėsite ją atidarę.');
        nukreipti('index.php');
    }
}

$antraste = 'Registracija';
require __DIR__ . '/virsus.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h1 class="h4">Registracija</h1>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="vardas">Vardas</label>
                        <input class="form-control" id="vardas" name="vardas" value="<?= laukas('vardas') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="el_pastas">El. paštas</label>
                        <input class="form-control" type="email" id="el_pastas" name="el_pastas" value="<?= laukas('el_pastas') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slaptazodis">Slaptažodis (bent 8 simboliai)</label>
                        <input class="form-control" type="password" id="slaptazodis" name="slaptazodis">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slaptazodis2">Pakartokite slaptažodį</label>
                        <input class="form-control" type="password" id="slaptazodis2" name="slaptazodis2">
                    </div>
                    <button class="btn btn-primary">Registruotis</button>
                    <a class="btn btn-link" href="index.php">Grįžti į prisijungimą</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/apacia.php'; ?>
