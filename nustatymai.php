<?php
// Sistemos nustatymai: el. pašto (SMTP) serveris ir pranešimų dažnumas (tik administratorius)
require_once __DIR__ . '/lib.php';
reikia_roles(['administratorius']);

$raktai = ['smtp_serveris', 'smtp_prievadas', 'smtp_siuntejas', 'smtp_vartotojas', 'smtp_slaptazodis', 'pranesimu_intervalas'];
// TAISYMAS 6.1: naujas nustatymas „prognozes_langas“ - atkomentuoti eilutes iki „TAISYMAS 6.1 pabaiga“
// $raktai[] = 'prognozes_langas';
// TAISYMAS 6.1 pabaiga

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prievadas = trim($_POST['smtp_prievadas'] ?? '');
    $siuntejas = trim($_POST['smtp_siuntejas'] ?? '');
    $intervalas = trim($_POST['pranesimu_intervalas'] ?? '');

    if (!ctype_digit($prievadas) || $prievadas < 1 || $prievadas > 65535) {
        $klaidos[] = 'SMTP prievadas turi būti sveikasis skaičius nuo 1 iki 65535.';
    }
    if (!filter_var($siuntejas, FILTER_VALIDATE_EMAIL)) {
        $klaidos[] = 'Neteisingas siuntėjo el. pašto adresas.';
    }
    if (!ctype_digit($intervalas) || $intervalas < 1 || $intervalas > 168) {
        $klaidos[] = 'Pranešimų intervalas turi būti sveikasis skaičius nuo 1 iki 168 valandų.';
    }
    // TAISYMAS 6.1: prognozės lango tikrinimas - atkomentuoti eilutes iki „TAISYMAS 6.1 pabaiga“
    // $langas = trim($_POST['prognozes_langas'] ?? '');
    // if (!ctype_digit($langas) || $langas < 1 || $langas > 168) {
    //     $klaidos[] = 'Prognozės langas turi būti sveikasis skaičius nuo 1 iki 168 valandų.';
    // }
    // TAISYMAS 6.1 pabaiga
    foreach ($raktai as $r) {
        if (mb_strlen(trim($_POST[$r] ?? '')) > 255) {
            $klaidos[] = 'Nustatymų reikšmės negali būti ilgesnės kaip 255 simboliai.';
            break;
        }
    }
    if (!$klaidos) {
        $u = db()->prepare('REPLACE INTO nustatymai (raktas, reiksme) VALUES (?, ?)');
        foreach ($raktai as $r) {
            $u->execute([$r, trim($_POST[$r] ?? '')]);
        }
        pranesimas('success', 'Nustatymai išsaugoti.');
        nukreipti('nustatymai.php');
    }
}

$antraste = 'Nustatymai';
require __DIR__ . '/virsus.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card">
            <div class="card-body">
                <h1 class="h4">Sistemos nustatymai</h1>
                <form method="post" novalidate>
                    <h2 class="h6 mt-3">El. pašto siuntimas (SMTP)</h2>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label" for="smtp_serveris">SMTP serveris (tuščias – laiškai tik įrašomi į žurnalą)</label>
                            <input class="form-control" id="smtp_serveris" name="smtp_serveris" value="<?= laukas('smtp_serveris', nustatymas('smtp_serveris')) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="smtp_prievadas">Prievadas</label>
                            <input class="form-control" id="smtp_prievadas" name="smtp_prievadas" value="<?= laukas('smtp_prievadas', nustatymas('smtp_prievadas', '1025')) ?>">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label" for="smtp_siuntejas">Siuntėjo el. paštas</label>
                            <input class="form-control" id="smtp_siuntejas" name="smtp_siuntejas" value="<?= laukas('smtp_siuntejas', nustatymas('smtp_siuntejas', 'portalas@portalas.lt')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="smtp_vartotojas">SMTP vartotojas (jei reikia)</label>
                            <input class="form-control" id="smtp_vartotojas" name="smtp_vartotojas" value="<?= laukas('smtp_vartotojas', nustatymas('smtp_vartotojas')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="smtp_slaptazodis">SMTP slaptažodis (jei reikia)</label>
                            <input class="form-control" type="password" id="smtp_slaptazodis" name="smtp_slaptazodis" value="<?= laukas('smtp_slaptazodis', nustatymas('smtp_slaptazodis')) ?>">
                        </div>
                    </div>
                    <h2 class="h6 mt-4">Vėjo pranešimai</h2>
                    <div class="mb-3">
                        <label class="form-label" for="pranesimu_intervalas">Mažiausias laiko tarpas tarp to paties pranešimo laiškų, val.</label>
                        <input class="form-control" id="pranesimu_intervalas" name="pranesimu_intervalas" value="<?= laukas('pranesimu_intervalas', nustatymas('pranesimu_intervalas', '12')) ?>">
                    </div>
                    <?php /* TAISYMAS 6.1: prognozės lango laukas - atkomentuoti (ištrinti šią ir paskutinę bloko eilutę)
                    <div class="mb-3">
                        <label class="form-label" for="prognozes_langas">Kiek valandų į priekį tikrinti prognozę, val.</label>
                        <input class="form-control" id="prognozes_langas" name="prognozes_langas" value="<?= laukas('prognozes_langas', nustatymas('prognozes_langas', '24')) ?>">
                    </div>
                    */ ?>
                    <button class="btn btn-primary">Išsaugoti</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/apacia.php'; ?>
