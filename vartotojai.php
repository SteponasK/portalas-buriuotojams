<?php
// Vartotojų valdymas (tik administratorius)
require_once __DIR__ . '/lib.php';
reikia_roles(['administratorius']);
$as = vartotojas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $veiksmas = $_POST['veiksmas'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($id === (int)$as['id']) {
        pranesimas('danger', 'Savo paskyros blokuoti ar šalinti negalima.');
    } elseif ($veiksmas === 'blokuoti') {
        db()->prepare('UPDATE vartotojai SET blokuotas = 1 - blokuotas WHERE id = ?')->execute([$id]);
        pranesimas('success', 'Vartotojo blokavimo būsena pakeista.');
    } elseif ($veiksmas === 'patvirtinti') {
        db()->prepare('UPDATE vartotojai SET patvirtintas = 1, patvirtinimo_kodas = NULL WHERE id = ?')->execute([$id]);
        pranesimas('success', 'Vartotojo paskyra patvirtinta.');
    } elseif ($veiksmas === 'trinti') {
        db()->prepare('DELETE FROM vartotojai WHERE id = ?')->execute([$id]);
        pranesimas('success', 'Vartotojas pašalintas.');
    }
    nukreipti('vartotojai.php');
}

$vartotojai = db()->query('SELECT v.*, (SELECT COUNT(*) FROM prenumeratos p WHERE p.vartotojo_id = v.id) AS pranesimu
                           FROM vartotojai v ORDER BY v.role, v.vardas')->fetchAll();

$antraste = 'Vartotojai';
require __DIR__ . '/virsus.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Vartotojų valdymas</h1>
    <a class="btn btn-primary" href="vartotojas.php">Naujas vartotojas</a>
</div>

<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Vardas</th><th>El. paštas</th><th>Rolė</th><th>Būsena</th><th>Pranešimų</th><th>Užregistruotas</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($vartotojai as $v): ?>
        <tr>
            <td><?= e($v['vardas']) ?></td>
            <td><?= e($v['el_pastas']) ?></td>
            <td><?= ROLES[$v['role']] ?></td>
            <td>
                <?php if ($v['blokuotas']): ?><span class="badge bg-danger">Užblokuotas</span>
                <?php elseif (!$v['patvirtintas']): ?><span class="badge bg-warning text-dark">Nepatvirtintas</span>
                <?php else: ?><span class="badge bg-success">Aktyvus</span><?php endif; ?>
            </td>
            <td><?= $v['pranesimu'] ?></td>
            <td><?= e(substr($v['sukurta'], 0, 10)) ?></td>
            <td class="text-end">
                <a class="btn btn-sm btn-outline-primary" href="vartotojas.php?id=<?= $v['id'] ?>">Redaguoti</a>
                <?php if ($v['id'] != $as['id']): ?>
                    <form method="post" class="d-inline">
                        <input type="hidden" name="id" value="<?= $v['id'] ?>">
                        <?php if (!$v['patvirtintas']): ?>
                            <button class="btn btn-sm btn-outline-success" name="veiksmas" value="patvirtinti">Patvirtinti</button>
                        <?php endif; ?>
                        <button class="btn btn-sm btn-outline-secondary" name="veiksmas" value="blokuoti"><?= $v['blokuotas'] ? 'Atblokuoti' : 'Blokuoti' ?></button>
                        <button class="btn btn-sm btn-outline-danger" name="veiksmas" value="trinti" onclick="return confirm('Ar tikrai pašalinti vartotoją?')">Šalinti</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/apacia.php'; ?>
