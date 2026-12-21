<?php
// Bendros funkcijos: duomenų bazė, sesija, teisių tikrinimas, pranešimai
require_once __DIR__ . '/config.php';
date_default_timezone_set('Europe/Vilnius');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Formų laukai visada turi būti tekstas (apsauga nuo adresų su masyvais, pvz., ?id[]=1)
$_GET = array_map(fn($r) => is_string($r) ? $r : '', $_GET);
$_POST = array_map(fn($r) => is_string($r) ? $r : '', $_POST);

// Nenumatyta klaida: vietoje tuščio puslapio parodomas lietuviškas pranešimas
set_exception_handler(function ($klaida) {
    error_log($klaida);
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
    }
    exit('Įvyko sistemos klaida. Operacija neįvykdyta, bandykite dar kartą arba kreipkitės į administratorių.');
});

// Rolių pavadinimai
const ROLES = [
    'vartotojas' => 'Vartotojas',
    'moderatorius' => 'Moderatorius',
    'administratorius' => 'Administratorius',
];

// Vėjo kryptys (iš kur pučia)
const KRYPTYS = ['Š' => 'Šiaurės', 'ŠR' => 'Šiaurės rytų', 'R' => 'Rytų', 'PR' => 'Pietryčių',
                 'P' => 'Pietų', 'PV' => 'Pietvakarių', 'V' => 'Vakarų', 'ŠV' => 'Šiaurės vakarų'];

// Savaitės dienos (numeriai kaip date('N'): 1 - pirmadienis, 7 - sekmadienis)
const DIENOS = [1 => 'Pr', 2 => 'An', 3 => 'Tr', 4 => 'Kt', 5 => 'Pn', 6 => 'Š', 7 => 'S'];

// TAISYMAS 6.7: slaptažodžio ilgis vienoje vietoje - atkomentuoti eilutes iki „TAISYMAS 6.7 pabaiga“
// const MIN_SLAPTAZODIS = 8;
// TAISYMAS 6.7 pabaiga

function db()
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

// Saugus teksto išvedimas į HTML
function e($tekstas)
{
    return htmlspecialchars((string)$tekstas, ENT_QUOTES, 'UTF-8');
}

// Formos lauko reikšmė (kad po klaidos duomenys liktų formoje)
function laukas($vardas, $numatyta = '')
{
    return e($_POST[$vardas] ?? $_GET[$vardas] ?? $numatyta);
}

// Vienkartinis pranešimas, rodomas kitame puslapyje
function pranesimas($tipas, $tekstas)
{
    $_SESSION['pranesimai'][] = ['tipas' => $tipas, 'tekstas' => $tekstas];
}

function nukreipti($puslapis)
{
    header('Location: ' . $puslapis);
    exit;
}

// Šiuo metu prisijungęs vartotojas (arba null)
function vartotojas()
{
    static $v = false;
    if ($v === false) {
        $v = null;
        if (!empty($_SESSION['vartotojo_id'])) {
            $u = db()->prepare('SELECT * FROM vartotojai WHERE id = ?');
            $u->execute([$_SESSION['vartotojo_id']]);
            $v = $u->fetch() ?: null;
            if ($v && $v['blokuotas']) {   // užblokuotas vartotojas iškart atjungiamas
                unset($_SESSION['vartotojo_id']);
                $v = null;
            }
        }
    }
    return $v;
}

function reikia_prisijungti()
{
    if (!vartotojas()) {
        pranesimas('danger', 'Norėdami naudotis sistema, turite prisijungti.');
        nukreipti('index.php');
    }
}

// Leidžia puslapį matyti tik nurodytoms rolėms
function reikia_roles(array $roles)
{
    reikia_prisijungti();
    if (!in_array(vartotojas()['role'], $roles, true)) {
        pranesimas('danger', 'Neturite teisės atlikti šio veiksmo.');
        nukreipti('zemelapis.php');
    }
}

// Sistemos nustatymas iš lentelės „nustatymai“
function nustatymas($raktas, $numatyta = '')
{
    $u = db()->prepare('SELECT reiksme FROM nustatymai WHERE raktas = ?');
    $u->execute([$raktas]);
    $r = $u->fetchColumn();
    return $r === false ? $numatyta : $r;
}

// Laipsniai (0-360) paverčiami kryptimi: Š, ŠR, R, PR, P, PV, V, ŠV
function kryptis_zodziu($laipsniai)
{
    $k = array_keys(KRYPTYS);
    return $k[(int)round(((int)$laipsniai % 360) / 45) % 8];
}

// Ar vėjo kryptis patenka į intervalą nuo-iki laipsnių.
// Jei nuo > iki, intervalas eina per šiaurę (pvz., 315-45 apima 350 ir 10).
// LAIPSNIAI: atkomentuoti eilutes iki „LAIPSNIAI pabaiga“
// function kryptis_tarp($laipsniai, $nuo, $iki)
// {
//     $laipsniai = (int)$laipsniai % 360;
//     if ($nuo <= $iki) {
//         return $laipsniai >= $nuo && $laipsniai <= $iki;
//     }
//     return $laipsniai >= $nuo || $laipsniai <= $iki;
// }
// LAIPSNIAI pabaiga

// Pranešimo laiko sąlyga žodžiais, pvz., „S 15–22 val.“
function laikas_zodziu($p)
{
    $dienos = $p['dienos'] ? implode(', ', array_map(fn($d) => DIENOS[$d], explode(',', $p['dienos']))) : 'Kasdien';
    $valandos = $p['valanda_nuo'] !== null ? " {$p['valanda_nuo']}–{$p['valanda_iki']} val." : '';
    return $dienos . $valandos;
}

// Pranešimo krypties sąlyga žodžiais
function salygos_kryptis($p)
{
    // LAIPSNIAI: atkomentuoti eilutes iki „LAIPSNIAI pabaiga“
    // if ($p['kryptis_nuo'] !== null) {
    //     return "{$p['kryptis_nuo']}°–{$p['kryptis_iki']}°";
    // }
    // LAIPSNIAI pabaiga
    return $p['kryptis'] ? KRYPTYS[$p['kryptis']] . ' (' . $p['kryptis'] . ')' : 'Bet kuri';
}

// Sistemos adresas (naudojamas nuorodoms el. laiškuose)
function bazinis_url()
{
    $kelias = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/portalas/x')), '/');
    return 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $kelias;
}
