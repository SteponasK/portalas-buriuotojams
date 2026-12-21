<?php
// Registracijos patvirtinimas pagal unikalų URL: patvirtinti.php?kodas=...
require_once __DIR__ . '/lib.php';

$kodas = $_GET['kodas'] ?? '';
$u = db()->prepare('SELECT id FROM vartotojai WHERE patvirtinimo_kodas = ? AND patvirtintas = 0');
$u->execute([$kodas]);
$v = $kodas !== '' ? $u->fetch() : false;

if ($v) {
    db()->prepare('UPDATE vartotojai SET patvirtintas = 1, patvirtinimo_kodas = NULL WHERE id = ?')->execute([$v['id']]);
    pranesimas('success', 'Registracija patvirtinta. Dabar galite prisijungti.');
} else {
    pranesimas('danger', 'Patvirtinimo nuoroda neteisinga arba jau panaudota.');
}
nukreipti('index.php');
