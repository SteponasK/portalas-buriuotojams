<?php
// Sistemos išsiųstų el. laiškų žurnalas (tik administratorius)
require_once __DIR__ . '/lib.php';
reikia_roles(['administratorius']);

$laiskai = db()->query('SELECT * FROM laiskai ORDER BY id DESC LIMIT 50')->fetchAll();

$antraste = 'Laiškai';
require __DIR__ . '/virsus.php';
?>
<h1 class="h3">El. laiškų žurnalas</h1>
<p class="text-muted">Visi sistemos suformuoti laiškai (registracijos patvirtinimai ir vėjo pranešimai). Stulpelis „Išsiųstas“ rodo,
    ar laišką pavyko perduoti SMTP serveriui, nurodytam nustatymuose.</p>

<?php foreach ($laiskai as $l): ?>
    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
            <span><strong><?= e($l['tema']) ?></strong> → <?= e($l['gavejas']) ?></span>
            <span>
                <?= e(substr($l['sukurta'], 0, 16)) ?>
                <?= $l['issiustas'] ? '<span class="badge bg-success">Išsiųstas</span>' : '<span class="badge bg-secondary">Neišsiųstas (nėra SMTP)</span>' ?>
            </span>
        </div>
        <div class="card-body"><pre class="mb-0" style="white-space: pre-wrap"><?= preg_replace('~(https?://\S+)~', '<a href="$1">$1</a>', e($l['turinys'])) ?></pre></div>
    </div>
<?php endforeach; ?>
<?php if (!$laiskai): ?>
    <div class="alert alert-info">Laiškų dar nėra.</div>
<?php endif; ?>
<?php require __DIR__ . '/apacia.php'; ?>
