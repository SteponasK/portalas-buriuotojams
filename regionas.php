<?php
// Vieno regiono prognozė: grafikas ir lentelė
require_once __DIR__ . '/lib.php';
reikia_prisijungti();

$u = db()->prepare('SELECT * FROM regionai WHERE id = ?');
$u->execute([(int)($_GET['id'] ?? 0)]);
$regionas = $u->fetch();
if (!$regionas) {
    pranesimas('danger', 'Toks regionas nerastas.');
    nukreipti('zemelapis.php');
}

$u = db()->prepare('SELECT * FROM orai WHERE regiono_id = ? AND laikas >= ? ORDER BY laikas LIMIT 60');
$u->execute([$regionas['id'], date('Y-m-d H:00:00')]);
$orai = $u->fetchAll();

$antraste = $regionas['pavadinimas'];
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Prognozė: <?= e($regionas['pavadinimas']) ?></h1>
<p><a href="zemelapis.php">← Atgal į žemėlapį</a></p>

<?php if (!$orai): ?>
    <div class="alert alert-warning">Šiam regionui prognozės duomenų dar nėra.</div>
<?php else: ?>
    <div class="card mb-4"><div class="card-body"><canvas id="grafikas" height="90"></canvas></div></div>
    <table class="table table-striped table-sm bg-white">
        <thead><tr><th>Laikas</th><th>Vėjo greitis</th><th>Gūsiai</th><th>Kryptis</th><th>Temperatūra</th></tr></thead>
        <tbody>
        <?php foreach ($orai as $o): ?>
            <tr>
                <td><?= e(substr($o['laikas'], 0, 16)) ?></td>
                <td><strong><?= e($o['vejo_greitis']) ?> m/s</strong></td>
                <td><?= e($o['vejo_gusiai']) ?> m/s</td>
                <td>
                    <span class="rodykle-lentelej" style="transform: rotate(<?= (int)$o['vejo_kryptis'] + 180 ?>deg)">↑</span>
                    <?= kryptis_zodziu($o['vejo_kryptis']) ?> (<?= (int)$o['vejo_kryptis'] ?>°)
                </td>
                <td><?= e($o['temperatura']) ?> °C</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <script src="assets/chart.js"></script>
    <script>
        var orai = <?= json_encode($orai) ?>;
        new Chart(document.getElementById('grafikas'), {
            type: 'line',
            data: {
                labels: orai.map(function (o) { return o.laikas.substring(5, 16); }),
                datasets: [
                    {label: 'Vėjo greitis, m/s', data: orai.map(function (o) { return o.vejo_greitis; }), borderColor: '#0b4f7a', tension: 0.3},
                    {label: 'Gūsiai, m/s', data: orai.map(function (o) { return o.vejo_gusiai; }), borderColor: '#e08a1e', borderDash: [5, 4], tension: 0.3},
                    {label: 'Temperatūra, °C', data: orai.map(function (o) { return o.temperatura; }), borderColor: '#c0392b', tension: 0.3}
                ]
            }
        });
    </script>
<?php endif; ?>
<?php require __DIR__ . '/apacia.php'; ?>
