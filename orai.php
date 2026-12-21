<?php
// Orų prognozių paėmimas iš interneto ir vartotojų pranešimų tikrinimas
require_once __DIR__ . '/pastas.php';

// Paima prognozes visiems regionams ir įrašo į lentelę „orai“.
// Grąžina [regionų skaičius, įrašų skaičius, klaidos tekstas].
function atnaujinti_orus()
{
    $regionu = 0;
    $irasu = 0;
    $klaidos = [];
    $kontekstas = stream_context_create(['http' => ['timeout' => 10, 'header' => "User-Agent: portalas-buriuotojams\r\n"]]);
    $irasyti = db()->prepare(
        'INSERT INTO orai (regiono_id, laikas, vejo_greitis, vejo_gusiai, vejo_kryptis, temperatura)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE vejo_greitis = VALUES(vejo_greitis), vejo_gusiai = VALUES(vejo_gusiai),
                                 vejo_kryptis = VALUES(vejo_kryptis), temperatura = VALUES(temperatura)'
    );

    foreach (db()->query('SELECT * FROM regionai ORDER BY pavadinimas') as $r) {
        $json = @file_get_contents(sprintf(ORU_API, rawurlencode($r['meteo_kodas'])), false, $kontekstas);
        $duomenys = $json ? json_decode($json, true) : null;
        if (empty($duomenys['forecastTimestamps'])) {
            $klaidos[] = 'Nepavyko gauti duomenų regionui „' . $r['pavadinimas'] . '“';
            continue;
        }
        $regionu++;
        foreach ($duomenys['forecastTimestamps'] as $t) {
            // API laikas pateikiamas UTC, saugome Lietuvos laiku
            $laikas = new DateTime($t['forecastTimeUtc'], new DateTimeZone('UTC'));
            $laikas->setTimezone(new DateTimeZone('Europe/Vilnius'));
            $irasyti->execute([$r['id'], $laikas->format('Y-m-d H:i:s'), $t['windSpeed'], $t['windGust'],
                               $t['windDirection'], $t['airTemperature']]);
            $irasu++;
        }
    }

    $klaida = mb_substr(implode('; ', $klaidos), 0, 1000);
    db()->prepare('INSERT INTO atnaujinimai (laikas, regionu, irasu, klaida) VALUES (?, ?, ?, ?)')
        ->execute([date('Y-m-d H:i:s'), $regionu, $irasu, $klaida]);

    $laisku = tikrinti_prenumeratas();
    return [$regionu, $irasu, $klaida, $laisku];
}

// Patikrina, ar artimiausių 24 val. prognozėje atsirado vartotojo norimas vėjas
// (greitis, kryptis, o jei nurodyta - ir savaitės diena bei valandos).
// Jei taip - išsiunčia el. laišką. Grąžina išsiųstų pranešimų skaičių.
function tikrinti_prenumeratas()
{
    $dabar = date('Y-m-d H:i:s');
    $iki = date('Y-m-d H:i:s', time() + 24 * 3600);
    // TAISYMAS 6.1: prognozės langas iš nustatymų, ne 24 val. - atkomentuoti eilutes iki „TAISYMAS 6.1 pabaiga“
    // $iki = date('Y-m-d H:i:s', time() + (int)nustatymas('prognozes_langas', '24') * 3600);
    // TAISYMAS 6.1 pabaiga
    $intervalas = max(1, (int)nustatymas('pranesimu_intervalas', '12'));   // valandomis
    $laisku = 0;

    $prenumeratos = db()->query(
        'SELECT p.*, v.el_pastas, v.vardas, r.pavadinimas
         FROM prenumeratos p
         JOIN vartotojai v ON v.id = p.vartotojo_id AND v.patvirtintas = 1 AND v.blokuotas = 0
         JOIN regionai r ON r.id = p.regiono_id
         WHERE p.aktyvi = 1'
    )->fetchAll();

    foreach ($prenumeratos as $p) {
        // tam pačiam vartotojui apie tą patį nesiunčiame dažniau nei nustatytas intervalas
        if ($p['paskutinis_pranesimas'] && strtotime($p['paskutinis_pranesimas']) > time() - $intervalas * 3600) {
            continue;
        }
        $u = db()->prepare('SELECT * FROM orai WHERE regiono_id = ? AND laikas BETWEEN ? AND ?
                            AND vejo_greitis BETWEEN ? AND ? ORDER BY laikas');
        $u->execute([$p['regiono_id'], $dabar, $iki, $p['min_vejas'], $p['max_vejas']]);
        // TAISYMAS 6.8: dienos ir valandos atrenkamos SQL užklausoje (nedaryti kartu su 6.2) - atkomentuoti eilutes iki „TAISYMAS 6.8 pabaiga“
        // $u = db()->prepare('SELECT * FROM orai WHERE regiono_id = ? AND laikas BETWEEN ? AND ?
        //                     AND vejo_greitis BETWEEN ? AND ?
        //                     AND (? IS NULL OR FIND_IN_SET(WEEKDAY(laikas) + 1, ?))
        //                     AND (? IS NULL OR HOUR(laikas) BETWEEN ? AND ?)
        //                     ORDER BY laikas');
        // $u->execute([$p['regiono_id'], $dabar, $iki, $p['min_vejas'], $p['max_vejas'],
        //              $p['dienos'], $p['dienos'], $p['valanda_nuo'], $p['valanda_nuo'], $p['valanda_iki']]);
        // TAISYMAS 6.8 pabaiga
        // TAISYMAS 6.5: laiške visos tinkamos valandos (taip pat 6.5 blokai žemiau) - atkomentuoti eilutes iki „TAISYMAS 6.5 pabaiga“
        // $tinka = [];
        // TAISYMAS 6.5 pabaiga
        foreach ($u as $o) {
            if ($p['kryptis'] !== null && $p['kryptis'] !== '' && kryptis_zodziu($o['vejo_kryptis']) !== $p['kryptis']) {
                continue;
            }
            // LAIPSNIAI: krypties laipsnių sąlyga - atkomentuoti eilutes iki „LAIPSNIAI pabaiga“
            // if ($p['kryptis_nuo'] !== null && !kryptis_tarp($o['vejo_kryptis'], $p['kryptis_nuo'], $p['kryptis_iki'])) {
            //     continue;
            // }
            // LAIPSNIAI pabaiga
            // savaitės diena ir valanda - tik tada, kai vartotojas gali buriuoti
            $diena = date('N', strtotime($o['laikas']));
            $valanda = (int)date('G', strtotime($o['laikas']));
            if ($p['dienos'] && !in_array($diena, explode(',', $p['dienos']))) {
                continue;
            }
            if ($p['valanda_nuo'] !== null && ($valanda < $p['valanda_nuo'] || $valanda > $p['valanda_iki'])) {   // TAISYMAS 6.2 SENA - užkomentuoti
            // if ($p['valanda_nuo'] !== null && !kryptis_tarp($valanda, $p['valanda_nuo'], $p['valanda_iki'])) {   // TAISYMAS 6.2 NAUJA - atkomentuoti (reikia kryptis_tarp() iš lib.php)
                continue;
            }
            // TAISYMAS 6.6: neviršyti nurodytų gūsių - atkomentuoti eilutes iki „TAISYMAS 6.6 pabaiga“
            // if ($p['max_gusiai'] !== null && $o['vejo_gusiai'] > $p['max_gusiai']) {
            //     continue;
            // }
            // TAISYMAS 6.6 pabaiga
            // TAISYMAS 6.5: surinkti visas tinkamas valandas vietoje vieno laiško - atkomentuoti eilutes iki „TAISYMAS 6.5 pabaiga“
            // $tinka[] = DIENOS[$diena] . ' ' . substr($o['laikas'], 0, 16) . " - {$o['vejo_greitis']} m/s, " . kryptis_zodziu($o['vejo_kryptis']);
            // continue;
            // TAISYMAS 6.5 pabaiga
            $tekstas = "Sveiki, {$p['vardas']},\n\n"
                . "regione „{$p['pavadinimas']}“ prognozuojamas Jūsų norimas vėjas.\n\n"
                . 'Laikas: ' . DIENOS[$diena] . ', ' . substr($o['laikas'], 0, 16) . "\n"
                . "Vėjo greitis: {$o['vejo_greitis']} m/s (gūsiai iki {$o['vejo_gusiai']} m/s)\n"
                . 'Vėjo kryptis: ' . kryptis_zodziu($o['vejo_kryptis']) . " ({$o['vejo_kryptis']}°)\n"
                . "Oro temperatūra: {$o['temperatura']} °C\n\n"
                . "Jūsų nustatyta sąlyga: vėjas nuo {$p['min_vejas']} iki {$p['max_vejas']} m/s; "
                . 'kryptis: ' . salygos_kryptis($p) . '; laikas: ' . laikas_zodziu($p) . ".\n\n"
                . 'Portalas buriuotojams';
            siusti_laiska($p['el_pastas'], 'Norimas vėjas regione ' . $p['pavadinimas'], $tekstas);
            db()->prepare('UPDATE prenumeratos SET paskutinis_pranesimas = ? WHERE id = ?')->execute([$dabar, $p['id']]);
            $laisku++;
            break;   // vienai prenumeratai užtenka vieno laiško
        }
        // TAISYMAS 6.5: vienas laiškas su visomis tinkamomis valandomis - atkomentuoti eilutes iki „TAISYMAS 6.5 pabaiga“
        // if (!empty($tinka)) {
        //     $tekstas = "Sveiki, {$p['vardas']},\n\nregione „{$p['pavadinimas']}“ norimas vėjas prognozuojamas:\n"
        //         . implode("\n", $tinka) . "\n\nPortalas buriuotojams";
        //     siusti_laiska($p['el_pastas'], 'Norimas vėjas regione ' . $p['pavadinimas'], $tekstas);
        //     db()->prepare('UPDATE prenumeratos SET paskutinis_pranesimas = ? WHERE id = ?')->execute([$dabar, $p['id']]);
        //     $laisku++;
        // }
        // TAISYMAS 6.5 pabaiga
    }
    return $laisku;
}

// Regiono orai šiuo metu (artimiausias dabartiniam laikui įrašas)
function dabartiniai_orai($regiono_id)
{
    $u = db()->prepare('SELECT * FROM orai WHERE regiono_id = ?
                        ORDER BY ABS(TIMESTAMPDIFF(MINUTE, laikas, ?)) LIMIT 1');
    $u->execute([$regiono_id, date('Y-m-d H:i:s')]);
    return $u->fetch() ?: null;
}
