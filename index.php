<?php
// Titulinis puslapis ir prisijungimas
require_once __DIR__ . '/lib.php';

if (vartotojas()) {
    nukreipti('zemelapis.php');
}

$klaidos = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pastas = trim($_POST['el_pastas'] ?? '');
    $slapt = $_POST['slaptazodis'] ?? '';

    if ($pastas === '' || $slapt === '') {
        $klaidos[] = 'Įveskite el. paštą ir slaptažodį.';
    } else {
        $u = db()->prepare('SELECT * FROM vartotojai WHERE el_pastas = ?');
        $u->execute([$pastas]);
        $v = $u->fetch();
        if (!$v || !password_verify($slapt, $v['slaptazodis'])) {
            $klaidos[] = 'Neteisingas el. paštas arba slaptažodis.';
        } elseif (!$v['patvirtintas']) {
            $klaidos[] = 'Paskyra dar nepatvirtinta. Paspauskite nuorodą, kurią gavote el. paštu.';
        } elseif ($v['blokuotas']) {
            $klaidos[] = 'Jūsų paskyra užblokuota. Kreipkitės į administratorių.';
        } else {
            session_regenerate_id(true);
            $_SESSION['vartotojo_id'] = $v['id'];
            $_SESSION['prisijungimo_laikas'] = time();
            pranesimas('success', 'Sėkmingai prisijungėte. Sveiki, ' . $v['vardas'] . '!');
            nukreipti('zemelapis.php');
        }
    }
}

$antraste = 'Prisijungimas';
require __DIR__ . '/virsus.php';
?>
<div class="row justify-content-center">
    <div class="col-md-7 text-center mb-4">
        <h1>Portalas buriuotojams</h1>
        <p class="lead mb-1">Kompiuterių tinklai ir internetinės technologijos. IT projektas</p>
        <p>Autorius: <strong>Steponas Kaminskas</strong>, IFF-4/5</p>
        <p class="text-muted">Vėjo ir orų prognozės Lietuvos regionuose viename žemėlapyje, pranešimai el. paštu
            apie norimą vėją ir vėjo ataskaitos.</p>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h4">Prisijungimas</h2>
                <form method="post" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="el_pastas">El. paštas</label>
                        <input class="form-control" type="email" id="el_pastas" name="el_pastas" value="<?= laukas('el_pastas') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="slaptazodis">Slaptažodis</label>
                        <input class="form-control" type="password" id="slaptazodis" name="slaptazodis">
                    </div>
                    <button class="btn btn-primary">Prisijungti</button>
                    <a class="btn btn-link" href="registracija.php">Registruotis</a>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/apacia.php'; ?>
