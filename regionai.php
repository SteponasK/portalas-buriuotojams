<?php
// Regionų valdymas (moderatorius ir administratorius)
require_once __DIR__ . '/lib.php';
reikia_roles(['moderatorius', 'administratorius']);

$klaidos = [];
$redaguojamas = null;
if (isset($_GET['redaguoti'])) {
    $u = db()->prepare('SELECT * FROM regionai WHERE id = ?');
    $u->execute([(int)$_GET['redaguoti']]);
    $redaguojamas = $u->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $veiksmas = $_POST['veiksmas'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($veiksmas === 'trinti') {
        db()->prepare('DELETE FROM regionai WHERE id = ?')->execute([$id]);
        pranesimas('success', 'Regionas pašalintas kartu su jo orų duomenimis ir pranešimais.');
        nukreipti('regionai.php');
    }
    if ($veiksmas === 'issaugoti') {
        $pavadinimas = trim($_POST['pavadinimas'] ?? '');
        $kodas = strtolower(trim($_POST['meteo_kodas'] ?? ''));
        $platuma = str_replace(',', '.', trim($_POST['platuma'] ?? ''));
        $ilguma = str_replace(',', '.', trim($_POST['ilguma'] ?? ''));

        if (mb_strlen($pavadinimas) < 2 || mb_strlen($pavadinimas) > 60) {
            $klaidos[] = 'Pavadinimas turi būti nuo 2 iki 60 simbolių.';
        }
        if (!preg_match('/^[a-z0-9-]{2,60}$/', $kodas)) {
            $klaidos[] = 'Vietovės kodas gali būti sudarytas tik iš mažųjų lotyniškų raidžių, skaičių ir brūkšnelių (pvz., klaipeda).';
        }
        if (!is_numeric($platuma) || $platuma < 53.8 || $platuma > 56.5) {
            $klaidos[] = 'Platuma turi būti skaičius nuo 53.8 iki 56.5 (Lietuvos teritorija).';
        }
        if (!is_numeric($ilguma) || $ilguma < 20.9 || $ilguma > 26.9) {
            $klaidos[] = 'Ilguma turi būti skaičius nuo 20.9 iki 26.9 (Lietuvos teritorija).';
        }
        if (!$klaidos) {
            $u = db()->prepare('SELECT id FROM regionai WHERE meteo_kodas = ? AND id <> ?');
            $u->execute([$kodas, $id]);
            if ($u->fetch()) {
                $klaidos[] = 'Regionas su tokiu vietovės kodu jau yra.';
            }
        }

        if (!$klaidos) {
            if ($id) {
                db()->prepare('UPDATE regionai SET pavadinimas = ?, meteo_kodas = ?, platuma = ?, ilguma = ? WHERE id = ?')
                    ->execute([$pavadinimas, $kodas, $platuma, $ilguma, $id]);
                pranesimas('success', 'Regiono duomenys atnaujinti.');
            } else {
                db()->prepare('INSERT INTO regionai (pavadinimas, meteo_kodas, platuma, ilguma) VALUES (?, ?, ?, ?)')
                    ->execute([$pavadinimas, $kodas, $platuma, $ilguma]);
                pranesimas('success', 'Regionas sukurtas. Jo orų duomenys atsiras po kito duomenų atnaujinimo.');
            }
            nukreipti('regionai.php');
        }
    }
}

$regionai = db()->query('SELECT r.*, (SELECT COUNT(*) FROM orai o WHERE o.regiono_id = r.id) AS irasu
                         FROM regionai r ORDER BY r.pavadinimas')->fetchAll();

$antraste = 'Regionai';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Regionų valdymas</h1>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5"><?= $redaguojamas ? 'Regiono redagavimas' : 'Naujas regionas' ?></h2>
        <form method="post" action="regionai.php<?= $redaguojamas ? '?redaguoti=' . $redaguojamas['id'] : '' ?>" class="row g-3" novalidate>
            <input type="hidden" name="veiksmas" value="issaugoti">
            <input type="hidden" name="id" value="<?= $redaguojamas['id'] ?? 0 ?>">
            <div class="col-md-3">
                <label class="form-label" for="pavadinimas">Pavadinimas</label>
                <input class="form-control" id="pavadinimas" name="pavadinimas" value="<?= laukas('pavadinimas', $redaguojamas['pavadinimas'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="meteo_kodas">Vietovės kodas (api.meteo.lt)</label>
                <input class="form-control" id="meteo_kodas" name="meteo_kodas" value="<?= laukas('meteo_kodas', $redaguojamas['meteo_kodas'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="platuma">Platuma</label>
                <input class="form-control" id="platuma" name="platuma" value="<?= laukas('platuma', $redaguojamas['platuma'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="ilguma">Ilguma</label>
                <input class="form-control" id="ilguma" name="ilguma" value="<?= laukas('ilguma', $redaguojamas['ilguma'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-primary w-100">Išsaugoti</button>
            </div>
            <?php if ($redaguojamas): ?>
                <div class="col-12"><a href="regionai.php">Atšaukti redagavimą</a></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Pavadinimas</th><th>Vietovės kodas</th><th>Platuma</th><th>Ilguma</th><th>Orų įrašų</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($regionai as $r): ?>
        <tr>
            <td><?= e($r['pavadinimas']) ?></td>
            <td><?= e($r['meteo_kodas']) ?></td>
            <td><?= e($r['platuma']) ?></td>
            <td><?= e($r['ilguma']) ?></td>
            <td><?= $r['irasu'] ?></td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="regionai.php?redaguoti=<?= $r['id'] ?>">Redaguoti</a>
                <form method="post" class="d-inline">
                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" name="veiksmas" value="trinti" onclick="return confirm('Ar tikrai pašalinti regioną ir visus jo duomenis?')">Šalinti</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/apacia.php'; ?>
