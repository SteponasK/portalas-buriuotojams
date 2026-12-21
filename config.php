<?php
// Prisijungimo prie duomenų bazės nustatymai
// VM: localhost. Lokaliai (Docker) serveris paleidžiamas su PORTALAS_DB_HOST="127.0.0.1;port=3317"
define('DB_HOST', getenv('PORTALAS_DB_HOST') ?: 'localhost');
define('DB_NAME', 'portalas');
define('DB_USER', 'portalas');
define('DB_PASS', 'Portalas_2026!');

// Orų duomenų šaltinis (Lietuvos hidrometeorologijos tarnybos viešas API)
define('ORU_API', 'https://api.meteo.lt/v1/places/%s/forecasts/long-term');
