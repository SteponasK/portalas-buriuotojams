<?php
// Vėjo pranešimai: vartotojas nurodo regioną ir norimą vėją, o sistema praneša el. paštu, kai toks vėjas prognozuojamas
require_once __DIR__ . '/lib.php';
reikia_prisijungti();
$v = vartotojas();

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $veiksmas = $_POST['veiksmas'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($veiksmas === 'trinti') {
        db()->prepare('DELETE FROM prenumeratos WHERE id = ? AND vartotojo_id = ?')->execute([$id, $v['id']]);
        pranesimas('success', 'Pranešimas pašalintas.');
        nukreipti('prenumeratos.php');
    }
    if ($veiksmas === 'perjungti') {
        db()->prepare('UPDATE prenumeratos SET aktyvi = 1 - aktyvi WHERE id = ? AND vartotojo_id = ?')->execute([$id, $v['id']]);
        pranesimas('success', 'Pranešimo būsena pakeista.');
        nukreipti('prenumeratos.php');
    }
    if ($veiksmas === 'prideti') {
        $regiono_id = (int)($_POST['regiono_id'] ?? 0);
        $min = str_replace(',', '.', trim($_POST['min_vejas'] ?? ''));
        $max = str_replace(',', '.', trim($_POST['max_vejas'] ?? ''));
        $kryptis = $_POST['kryptis'] ?? '';
        $kryptis_nuo = '';
        $kryptis_iki = '';
        // LAIPSNIAI: kryptis laipsnių intervalu - atkomentuoti eilutes iki „LAIPSNIAI pabaiga“
        // $kryptis_nuo = trim($_POST['kryptis_nuo'] ?? '');
        // $kryptis_iki = trim($_POST['kryptis_iki'] ?? '');
        // LAIPSNIAI pabaiga
        $valanda_nuo = trim($_POST['valanda_nuo'] ?? '');
        $valanda_iki = trim($_POST['valanda_iki'] ?? '');
        $dienos = [];
        foreach (DIENOS as $nr => $pav) {
            if (!empty($_POST['diena' . $nr])) {
                $dienos[] = $nr;
            }
        }

        $u = db()->prepare('SELECT id FROM regionai WHERE id = ?');
        $u->execute([$regiono_id]);
        if (!$u->fetch()) {
            $klaidos[] = 'Pasirinkite regioną.';
        }
        if (!is_numeric($min) || $min < 0 || $min > 40) {
            $klaidos[] = 'Mažiausias vėjo greitis turi būti skaičius nuo 0 iki 40 m/s.';
        }
        if (!is_numeric($max) || $max < 0 || $max > 40) {
            $klaidos[] = 'Didžiausias vėjo greitis turi būti skaičius nuo 0 iki 40 m/s.';
        }
        if (is_numeric($min) && is_numeric($max) && $max < $min) {
            $klaidos[] = 'Didžiausias vėjo greitis negali būti mažesnis už mažiausią.';
        }
        if ($kryptis !== '' && !isset(KRYPTYS[$kryptis])) {
            $klaidos[] = 'Neteisinga vėjo kryptis.';
        }
        // LAIPSNIAI: laipsnių tikrinimas - atkomentuoti eilutes iki „LAIPSNIAI pabaiga“
        // if ($kryptis_nuo !== '' || $kryptis_iki !== '') {
        //     if (!ctype_digit($kryptis_nuo) || !ctype_digit($kryptis_iki) || $kryptis_nuo > 359 || $kryptis_iki > 359) {
        //         $klaidos[] = 'Krypties laipsniai „nuo“ ir „iki“ turi būti sveikieji skaičiai nuo 0 iki 359.';
        //     }
        //     if ($kryptis !== '') {
        //         $klaidos[] = 'Pasirinkite arba kryptį iš sąrašo, arba laipsnių intervalą, bet ne abu.';
        //     }
        // }
        // LAIPSNIAI pabaiga
        if ($valanda_nuo !== '' || $valanda_iki !== '') {
            if (!ctype_digit($valanda_nuo) || !ctype_digit($valanda_iki) || $valanda_nuo > 23 || $valanda_iki > 23) {
                $klaidos[] = 'Valandos „nuo“ ir „iki“ turi būti sveikieji skaičiai nuo 0 iki 23.';
            } elseif ($valanda_iki < $valanda_nuo) {   // TAISYMAS 6.2 SENA - užkomentuoti
                $klaidos[] = 'Valanda „iki“ negali būti mažesnė už valandą „nuo“.';   // TAISYMAS 6.2 SENA - užkomentuoti
            }
        }

        // TAISYMAS 6.3: neleisti dviejų vienodų pranešimų - atkomentuoti eilutes iki „TAISYMAS 6.3 pabaiga“
        // $u = db()->prepare('SELECT COUNT(*) FROM prenumeratos WHERE vartotojo_id = ? AND regiono_id = ? AND min_vejas = ? AND max_vejas = ?');
        // $u->execute([$v['id'], $regiono_id, $min, $max]);
        // if ($u->fetchColumn() > 0) {
        //     $klaidos[] = 'Toks pranešimas šiam regionui jau yra.';
        // }
        // TAISYMAS 6.3 pabaiga
        // 6.6 prieš atkomentuojant DB: sudo mysql portalas -e "ALTER TABLE prenumeratos ADD max_gusiai DECIMAL(4,1) NULL"
        // TAISYMAS 6.6: gūsių riba (nuskaitymas ir tikrinimas) - atkomentuoti eilutes iki „TAISYMAS 6.6 pabaiga“
        // $max_gusiai = str_replace(',', '.', trim($_POST['max_gusiai'] ?? ''));
        // if ($max_gusiai !== '' && (!is_numeric($max_gusiai) || $max_gusiai < 0 || $max_gusiai > 60)) {
        //     $klaidos[] = 'Gūsiai iki turi būti skaičius nuo 0 iki 60 m/s.';
        // }
        // TAISYMAS 6.6 pabaiga
        if (!$klaidos) {
            db()->prepare('INSERT INTO prenumeratos (vartotojo_id, regiono_id, min_vejas, max_vejas, kryptis, kryptis_nuo, kryptis_iki,
                                                     dienos, valanda_nuo, valanda_iki, aktyvi)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
                ->execute([$v['id'], $regiono_id, $min, $max, $kryptis === '' ? null : $kryptis,
                           $kryptis_nuo === '' ? null : $kryptis_nuo, $kryptis_iki === '' ? null : $kryptis_iki,
                           $dienos ? implode(',', $dienos) : null,
                           $valanda_nuo === '' ? null : $valanda_nuo, $valanda_iki === '' ? null : $valanda_iki]);
            // TAISYMAS 6.6: įrašyti gūsių ribą - atkomentuoti eilutes iki „TAISYMAS 6.6 pabaiga“
            // db()->prepare('UPDATE prenumeratos SET max_gusiai = ? WHERE id = ?')
            //     ->execute([$max_gusiai === '' ? null : $max_gusiai, db()->lastInsertId()]);
            // TAISYMAS 6.6 pabaiga
            pranesimas('success', 'Pranešimas sukurtas. Kai prognozėje atsiras toks vėjas, gausite laišką adresu ' . $v['el_pastas'] . '.');
            nukreipti('prenumeratos.php');
        }
    }
}

$regionai = db()->query('SELECT * FROM regionai ORDER BY pavadinimas')->fetchAll();
$u = db()->prepare('SELECT p.*, r.pavadinimas FROM prenumeratos p JOIN regionai r ON r.id = p.regiono_id
                    WHERE p.vartotojo_id = ? ORDER BY r.pavadinimas, p.min_vejas');
$u->execute([$v['id']]);
$prenumeratos = $u->fetchAll();

$antraste = 'Vėjo pranešimai';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Vėjo pranešimai el. paštu</h1>
<p class="text-muted">Nurodykite regioną, norimą vėją ir, jei reikia, kuriomis savaitės dienomis ir valandomis galite buriuoti.
    Kai artimiausių 24 valandų prognozėje atsiras toks vėjas, gausite laišką adresu <strong><?= e($v['el_pastas']) ?></strong>.</p>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5">Naujas pranešimas</h2>
        <form method="post" class="row g-3" novalidate>
            <input type="hidden" name="veiksmas" value="prideti">
            <div class="col-md-4">
                <label class="form-label" for="regiono_id">Regionas</label>
                <select class="form-select" id="regiono_id" name="regiono_id">
                    <option value="">– pasirinkite –</option>
                    <?php foreach ($regionai as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= ($_POST['regiono_id'] ?? '') == $r['id'] ? 'selected' : '' ?>><?= e($r['pavadinimas']) ?></option>
                    <?php endforeach; ?>
                </select>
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
                        <option value="<?= $kodas ?>" <?= ($_POST['kryptis'] ?? '') === $kodas ? 'selected' : '' ?>><?= $pav ?> (<?= $kodas ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php /* LAIPSNIAI: laipsnių laukai formoje - atkomentuoti (ištrinti šią ir paskutinę eilutę)
            <div class="col-md-3">
                <label class="form-label" for="kryptis_nuo">arba kryptis nuo, °</label>
                <input class="form-control" id="kryptis_nuo" name="kryptis_nuo" placeholder="0–359" value="<?= laukas('kryptis_nuo') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="kryptis_iki">kryptis iki, °</label>
                <input class="form-control" id="kryptis_iki" name="kryptis_iki" placeholder="0–359" value="<?= laukas('kryptis_iki') ?>">
            </div>
            */ ?>
            <div class="col-md-3">
                <label class="form-label" for="valanda_nuo">Valandos nuo</label>
                <input class="form-control" id="valanda_nuo" name="valanda_nuo" placeholder="0–23" value="<?= laukas('valanda_nuo') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="valanda_iki">Valandos iki</label>
                <input class="form-control" id="valanda_iki" name="valanda_iki" placeholder="0–23" value="<?= laukas('valanda_iki') ?>">
            </div>
            <div class="col-md-9">
                <span class="form-label d-block">Savaitės dienos <span class="text-muted">(nepažymėjus – kasdien)</span></span>
                <?php foreach (DIENOS as $nr => $pav): ?>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="diena<?= $nr ?>" name="diena<?= $nr ?>" value="1" <?= !empty($_POST['diena' . $nr]) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="diena<?= $nr ?>"><?= $pav ?></label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php /* TAISYMAS 6.6: gūsių laukas formoje - atkomentuoti (ištrinti šią ir paskutinę bloko eilutę)
            <div class="col-md-3">
                <label class="form-label" for="max_gusiai">Gūsiai iki, m/s</label>
                <input class="form-control" id="max_gusiai" name="max_gusiai" value="<?= laukas('max_gusiai') ?>">
            </div>
            */ ?>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-primary w-100">Sukurti</button>
            </div>
        </form>
    </div>
</div>

<h2 class="h5">Mano pranešimai</h2>
<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Regionas</th><th>Vėjo greitis</th><th>Kryptis</th><th>Laikas</th><th>Būsena</th><th>Paskutinį kartą pranešta</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($prenumeratos as $p): ?>
        <tr>
            <td><?= e($p['pavadinimas']) ?></td>
            <td><?= e($p['min_vejas']) ?>–<?= e($p['max_vejas']) ?> m/s</td>
            <td><?= salygos_kryptis($p) ?></td>
            <td><?= laikas_zodziu($p) ?></td>
            <td><?= $p['aktyvi'] ? '<span class="badge bg-success">Aktyvus</span>' : '<span class="badge bg-secondary">Išjungtas</span>' ?></td>
            <td><?= $p['paskutinis_pranesimas'] ? e(substr($p['paskutinis_pranesimas'], 0, 16)) : '–' ?></td>
            <td class="text-end">
                <form method="post" class="d-inline">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button class="btn btn-sm btn-outline-secondary" name="veiksmas" value="perjungti"><?= $p['aktyvi'] ? 'Išjungti' : 'Įjungti' ?></button>
                    <button class="btn btn-sm btn-outline-danger" name="veiksmas" value="trinti" onclick="return confirm('Ar tikrai pašalinti?')">Šalinti</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$prenumeratos): ?>
        <tr><td colspan="7" class="text-muted">Pranešimų dar nesukūrėte.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/apacia.php'; ?>
