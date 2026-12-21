<?php
// Ataskaita: kiek laiko per pasirinktą periodą buvo užfiksuotas norimas vėjo stiprumas, kryptis ir temperatūra
require_once __DIR__ . '/lib.php';
reikia_prisijungti();

$regionai = db()->query('SELECT * FROM regionai ORDER BY pavadinimas')->fetchAll();
$klaidos = [];
$rezultatas = null;

// Tuščias laukas reiškia „netaikyti“; kitu atveju turi būti skaičius
function skaicius_arba_null($vardas, $pavadinimas, &$klaidos)
{
    $r = str_replace(',', '.', trim($_GET[$vardas] ?? ''));
    if ($r === '') {
        return null;
    }
    if (!is_numeric($r)) {
        $klaidos[] = "Laukas „{$pavadinimas}“ turi būti skaičius.";
        return null;
    }
    return (float)$r;
}

if (isset($_GET['rodyti'])) {
    $regiono_id = (int)($_GET['regiono_id'] ?? 0);
    $nuo = $_GET['nuo'] ?? '';
    $iki = $_GET['iki'] ?? '';
    $kryptis = $_GET['kryptis'] ?? '';
    // TAISYMAS 6.4: kryptis laipsniais ataskaitoje (reikia kryptis_tarp() iš lib.php) - atkomentuoti eilutes iki „TAISYMAS 6.4 pabaiga“
    // $kryptis_nuo = trim($_GET['kryptis_nuo'] ?? '');
    // $kryptis_iki = trim($_GET['kryptis_iki'] ?? '');
    // if ($kryptis_nuo !== '' || $kryptis_iki !== '') {
    //     if (!ctype_digit($kryptis_nuo) || !ctype_digit($kryptis_iki) || $kryptis_nuo > 359 || $kryptis_iki > 359) {
    //         $klaidos[] = 'Krypties laipsniai „nuo“ ir „iki“ turi būti sveikieji skaičiai nuo 0 iki 359.';
    //     }
    // }
    // TAISYMAS 6.4 pabaiga
    $min_v = skaicius_arba_null('min_vejas', 'Vėjas nuo', $klaidos);
    $max_v = skaicius_arba_null('max_vejas', 'Vėjas iki', $klaidos);
    $min_t = skaicius_arba_null('min_temp', 'Temperatūra nuo', $klaidos);
    $max_t = skaicius_arba_null('max_temp', 'Temperatūra iki', $klaidos);

    $regionas = null;
    foreach ($regionai as $r) {
        if ($r['id'] == $regiono_id) {
            $regionas = $r;
        }
    }
    if (!$regionas) {
        $klaidos[] = 'Pasirinkite regioną.';
    }
    $d1 = DateTime::createFromFormat('Y-m-d', $nuo);
    $d2 = DateTime::createFromFormat('Y-m-d', $iki);
    if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $nuo || $d2->format('Y-m-d') !== $iki) {
        $klaidos[] = 'Nurodykite laikotarpio pradžią ir pabaigą (datos formatas MMMM-MM-DD).';
    } elseif ($d2 < $d1) {
        $klaidos[] = 'Laikotarpio pabaiga negali būti ankstesnė už pradžią.';
    }
    if ($min_v !== null && $max_v !== null && $max_v < $min_v) {
        $klaidos[] = 'Vėjas „iki“ negali būti mažesnis už vėją „nuo“.';
    }
    if ($min_t !== null && $max_t !== null && $max_t < $min_t) {
        $klaidos[] = 'Temperatūra „iki“ negali būti mažesnė už temperatūrą „nuo“.';
    }
    if ($kryptis !== '' && !isset(KRYPTYS[$kryptis])) {
        $klaidos[] = 'Neteisinga vėjo kryptis.';
    }

    if (!$klaidos) {
        $u = db()->prepare('SELECT * FROM orai WHERE regiono_id = ? AND laikas BETWEEN ? AND ? ORDER BY laikas');
        $u->execute([$regiono_id, $nuo . ' 00:00:00', $iki . ' 23:59:59']);
        $orai = $u->fetchAll();

        $rezultatas = ['viso' => 0, 'vejas' => 0, 'kryptis' => 0, 'temp' => 0, 'visi' => 0, 'dienos' => []];
        foreach ($orai as $i => $o) {
            // Įrašo trukmė - laikas iki kito įrašo (prognozės būna kas 1, 3 arba 6 val.)
            $trukme = 1;
            if (isset($orai[$i + 1])) {
                $trukme = min(6, max(1, (strtotime($orai[$i + 1]['laikas']) - strtotime($o['laikas'])) / 3600));
            }
            $tinka_vejas = ($min_v === null || $o['vejo_greitis'] >= $min_v) && ($max_v === null || $o['vejo_greitis'] <= $max_v);
            $tinka_kryptis = $kryptis === '' || kryptis_zodziu($o['vejo_kryptis']) === $kryptis;
            // TAISYMAS 6.4: laipsnių sąlyga - atkomentuoti eilutes iki „TAISYMAS 6.4 pabaiga“
            // $tinka_kryptis = $tinka_kryptis && ($kryptis_nuo === '' || kryptis_tarp($o['vejo_kryptis'], (int)$kryptis_nuo, (int)$kryptis_iki));
            // TAISYMAS 6.4 pabaiga
            $tinka_temp = ($min_t === null || $o['temperatura'] >= $min_t) && ($max_t === null || $o['temperatura'] <= $max_t);

            $diena = substr($o['laikas'], 0, 10);
            $rezultatas['dienos'][$diena] = $rezultatas['dienos'][$diena] ?? 0;
            $rezultatas['viso'] += $trukme;
            $rezultatas['vejas'] += $tinka_vejas ? $trukme : 0;
            $rezultatas['kryptis'] += $tinka_kryptis ? $trukme : 0;
            $rezultatas['temp'] += $tinka_temp ? $trukme : 0;
            if ($tinka_vejas && $tinka_kryptis && $tinka_temp) {
                $rezultatas['visi'] += $trukme;
                $rezultatas['dienos'][$diena] += $trukme;
            }
        }
    }
}

// Valandos ir procentai nuo viso laikotarpio
function val($valandos, $viso)
{
    return round($valandos) . ' val. (' . ($viso > 0 ? round($valandos / $viso * 100) : 0) . ' %)';
}

$antraste = 'Ataskaitos';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Vėjo ataskaita</h1>
<p class="text-muted">Ataskaita parodo, kiek laiko per pasirinktą laikotarpį regione buvo užfiksuotas norimas vėjo stiprumas,
    vėjo kryptis ir oro temperatūra. Neužpildyta sąlyga netaikoma.</p>

<div class="card mb-4">
    <div class="card-body">
        <form method="get" class="row g-3" novalidate>
            <div class="col-md-4">
                <label class="form-label" for="regiono_id">Regionas</label>
                <select class="form-select" id="regiono_id" name="regiono_id">
                    <option value="">– pasirinkite –</option>
                    <?php foreach ($regionai as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= ($_GET['regiono_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= e($r['pavadinimas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="nuo">Laikotarpis nuo</label>
                <input class="form-control" type="date" id="nuo" name="nuo" value="<?= laukas('nuo', date('Y-m-d', time() - 7 * 86400)) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="iki">Laikotarpis iki</label>
                <input class="form-control" type="date" id="iki" name="iki" value="<?= laukas('iki', date('Y-m-d')) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="min_vejas">Vėjas nuo, m/s</label>
                <input class="form-control" id="min_vejas" name="min_vejas" value="<?= laukas('min_vejas') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="max_vejas">Vėjas iki, m/s</label>
                <input class="form-control" id="max_vejas" name="max_vejas" value="<?= laukas('max_vejas') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kryptis">Vėjo kryptis</label>
                <select class="form-select" id="kryptis" name="kryptis">
                    <option value="">Bet kuri</option>
                    <?php foreach (KRYPTYS as $kodas => $pav): ?>
                        <option value="<?= $kodas ?>" <?= ($_GET['kryptis'] ?? '') === $kodas ? 'selected' : '' ?>><?= $pav ?> (<?= $kodas ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php /* TAISYMAS 6.4: laipsnių laukai - atkomentuoti (ištrinti šią ir paskutinę bloko eilutę)
            <div class="col-md-2">
                <label class="form-label" for="kryptis_nuo">arba kryptis nuo, °</label>
                <input class="form-control" id="kryptis_nuo" name="kryptis_nuo" placeholder="0–359" value="<?= laukas('kryptis_nuo') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="kryptis_iki">kryptis iki, °</label>
                <input class="form-control" id="kryptis_iki" name="kryptis_iki" placeholder="0–359" value="<?= laukas('kryptis_iki') ?>">
            </div>
            */ ?>
            <div class="col-md-2">
                <label class="form-label" for="min_temp">Temp. nuo, °C</label>
                <input class="form-control" id="min_temp" name="min_temp" value="<?= laukas('min_temp') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="max_temp">Temp. iki, °C</label>
                <input class="form-control" id="max_temp" name="max_temp" value="<?= laukas('max_temp') ?>">
            </div>
            <div class="col-12">
                <button class="btn btn-primary" name="rodyti" value="1">Rodyti ataskaitą</button>
            </div>
        </form>
    </div>
</div>

<?php if ($rezultatas && $rezultatas['viso'] == 0): ?>
    <div class="alert alert-warning">Pasirinktu laikotarpiu šiam regionui duomenų nėra.</div>
<?php elseif ($rezultatas): ?>
    <h2 class="h5">Rezultatas: <?= e($regionas['pavadinimas']) ?>, <?= e($nuo) ?> – <?= e($iki) ?></h2>
    <table class="table bg-white">
        <tr><th>Laikotarpio trukmė, kuriai yra duomenys</th><td><?= round($rezultatas['viso']) ?> val.</td></tr>
        <tr><th>Norimas vėjo stiprumas</th><td><?= val($rezultatas['vejas'], $rezultatas['viso']) ?></td></tr>
        <tr><th>Norima vėjo kryptis</th><td><?= val($rezultatas['kryptis'], $rezultatas['viso']) ?></td></tr>
        <tr><th>Norima oro temperatūra</th><td><?= val($rezultatas['temp'], $rezultatas['viso']) ?></td></tr>
        <tr class="table-success"><th>Visos sąlygos vienu metu</th><td><strong><?= val($rezultatas['visi'], $rezultatas['viso']) ?></strong></td></tr>
    </table>
    <div class="card"><div class="card-body"><canvas id="grafikas" height="80"></canvas></div></div>
    <script src="assets/chart.js"></script>
    <script>
        var dienos = <?= json_encode($rezultatas['dienos']) ?>;
        new Chart(document.getElementById('grafikas'), {
            type: 'bar',
            data: {
                labels: Object.keys(dienos),
                datasets: [{label: 'Valandos per dieną, kai tenkinamos visos sąlygos', data: Object.values(dienos), backgroundColor: '#2e9e5b'}]
            },
            options: {scales: {y: {beginAtZero: true, max: 24}}}
        });
    </script>
<?php endif; ?>
<?php require __DIR__ . '/apacia.php'; ?>
