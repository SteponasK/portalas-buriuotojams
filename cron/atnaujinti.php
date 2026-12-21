<?php
// Automatinis orų atnaujinimas. Paleidžiamas per cron kas valandą:
//   0 * * * * php /var/www/html/portalas/cron/atnaujinti.php
if (PHP_SAPI !== 'cli') {
    exit('Šis failas paleidžiamas tik iš komandinės eilutės.');
}
require_once __DIR__ . '/../orai.php';

[$regionu, $irasu, $klaida, $laisku] = atnaujinti_orus();
echo date('Y-m-d H:i:s') . " Atnaujinta regionų: $regionu, įrašų: $irasu, išsiųsta pranešimų: $laisku"
    . ($klaida ? ", klaidos: $klaida" : '') . "\n";
