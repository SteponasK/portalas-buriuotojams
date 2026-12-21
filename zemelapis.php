<?php
// Pagrindinis puslapis: visų regionų orai viename žemėlapyje
require_once __DIR__ . '/orai.php';
reikia_prisijungti();

$regionai = [];
foreach (db()->query('SELECT * FROM regionai ORDER BY pavadinimas') as $r) {
    $r['orai'] = dabartiniai_orai($r['id']);
    $regionai[] = $r;
}
$paskutinis = db()->query('SELECT MAX(laikas) FROM atnaujinimai WHERE regionu > 0')->fetchColumn();

$antraste = 'Žemėlapis';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">Vėjo žemėlapis</h1>
<p class="text-muted">
    Žymeklyje rodomas vėjo greitis (m/s), rodyklė rodo, kur link pučia vėjas. Paspauskite žymeklį, kad pamatytumėte daugiau.
    Duomenys paskutinį kartą atnaujinti: <strong><?= $paskutinis ? e(substr($paskutinis, 0, 16)) : 'dar neatnaujinti' ?></strong>.
</p>
<div id="zemelapis" class="mb-4"></div>

<h2 class="h5">Regionų orai šiuo metu</h2>
<table class="table table-striped table-sm bg-white align-middle">
    <thead>
    <tr><th>Regionas</th><th>Vėjo greitis</th><th>Gūsiai</th><th>Vėjo kryptis</th><th>Temperatūra</th><th>Prognozės laikas</th><th></th></tr>
    </thead>
    <tbody>
    <?php foreach ($regionai as $r): $o = $r['orai']; ?>
        <tr>
            <td><?= e($r['pavadinimas']) ?></td>
            <?php if ($o): ?>
                <td><strong><?= e($o['vejo_greitis']) ?> m/s</strong></td>
                <td><?= e($o['vejo_gusiai']) ?> m/s</td>
                <td>
                    <span class="rodykle-lentelej" style="transform: rotate(<?= (int)$o['vejo_kryptis'] + 180 ?>deg)">↑</span>
                    <?= kryptis_zodziu($o['vejo_kryptis']) ?> (<?= (int)$o['vejo_kryptis'] ?>°)
                </td>
                <td><?= e($o['temperatura']) ?> °C</td>
                <td><?= e(substr($o['laikas'], 0, 16)) ?></td>
            <?php else: ?>
                <td colspan="5" class="text-muted">Duomenų dar nėra</td>
            <?php endif; ?>
            <td><a class="btn btn-sm btn-outline-primary" href="regionas.php?id=<?= $r['id'] ?>">Prognozė</a></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$regionai): ?>
        <tr><td colspan="7" class="text-muted">Regionų dar nėra.</td></tr>
    <?php endif; ?>
    </tbody>
</table>

<script src="assets/leaflet.js"></script>
<script>
    var regionai = <?= json_encode($regionai, JSON_UNESCAPED_UNICODE) ?>;
    var zemelapis = L.map('zemelapis', {zoomControl: false}).setView([55.2, 23.9], 7);
    L.control.zoom({zoomInTitle: 'Priartinti', zoomOutTitle: 'Nutolinti'}).addTo(zemelapis);
    zemelapis.attributionControl.setPrefix(false);

    // Tekstas paverčiamas saugiu HTML
    function saugus(tekstas) {
        var d = document.createElement('div');
        d.textContent = tekstas;
        return d.innerHTML;
    }
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 12, attribution: '&copy; OpenStreetMap'
    }).addTo(zemelapis);

    // Žymeklio spalva pagal vėjo greitį
    function klase(greitis) {
        if (greitis < 4) return 'silpnas';
        if (greitis < 8) return 'vidutinis';
        if (greitis < 13) return 'stiprus';
        return 'audra';
    }

    regionai.forEach(function (r) {
        var o = r.orai;
        var html = o
            ? '<div class="vejas ' + klase(o.vejo_greitis) + '"><span class="rodykle" style="transform: rotate(' +
              (parseInt(o.vejo_kryptis) + 180) + 'deg)">↑</span>' + o.vejo_greitis + '</div>'
            : '<div class="vejas silpnas">?</div>';
        var tekstas = '<strong>' + saugus(r.pavadinimas) + '</strong><br>';
        if (o) {
            tekstas += 'Vėjas: ' + o.vejo_greitis + ' m/s (gūsiai ' + o.vejo_gusiai + ' m/s)<br>' +
                'Kryptis: ' + o.vejo_kryptis + '°<br>Temperatūra: ' + o.temperatura + ' °C<br>';
        }
        tekstas += '<a href="regionas.php?id=' + r.id + '">Visa prognozė</a>';
        L.marker([r.platuma, r.ilguma], {icon: L.divIcon({html: html, className: '', iconSize: [44, 44]})})
            .addTo(zemelapis).bindPopup(tekstas);
    });
</script>
<?php require __DIR__ . '/apacia.php'; ?>
