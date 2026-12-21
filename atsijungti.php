<?php
require_once __DIR__ . '/lib.php';

unset($_SESSION['vartotojo_id']);
session_regenerate_id(true);
pranesimas('success', 'Sėkmingai atsijungėte.');
nukreipti('index.php');
