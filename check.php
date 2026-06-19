<?php
/**
 * check.php — Page de diagnostic pour WampServer
 * Ouvrir : http://localhost/calendrier/check.php
 * SUPPRIMER ce fichier après vérification !
 */

$errors   = [];
$warnings = [];
$ok       = [];

// --- Version PHP ---
$phpVersion = phpversion();
if (version_compare($phpVersion, '7.1.0', '>=')) {
    $ok[] = "PHP $phpVersion ✓";
} else {
    $errors[] = "PHP $phpVersion — version 7.1+ requise. Changez la version PHP dans WampServer (clic gauche icône → PHP → Version).";
}

// --- Extensions requises ---
$requiredExt = ['json', 'session'];
foreach ($requiredExt as $ext) {
    if (extension_loaded($ext)) {
        $ok[] = "Extension PHP '$ext' ✓";
    } else {
        $errors[] = "Extension PHP '$ext' manquante.";
    }
}

// --- Fichiers JSON lisibles ---
$dataFiles = [
    __DIR__ . '/data/schedule.json',
    __DIR__ . '/data/users.json',
];
foreach ($dataFiles as $f) {
    $name = basename($f);
    if (!file_exists($f)) {
        $errors[] = "Fichier manquant : data/$name";
    } elseif (!is_readable($f)) {
        $errors[] = "Fichier non lisible : data/$name — vérifiez les permissions.";
    } elseif (!is_writable($f)) {
        $warnings[] = "Fichier non modifiable : data/$name — le calendrier sera en lecture seule.";
    } else {
        $ok[] = "data/$name lisible & modifiable ✓";
    }
}

// --- Dossier data ---
$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) {
    $errors[] = "Dossier 'data/' introuvable.";
} elseif (!is_writable($dataDir)) {
    $warnings[] = "Dossier 'data/' non accessible en écriture — ajout/suppression de cours impossible.";
} else {
    $ok[] = "Dossier data/ accessible en écriture ✓";
}

// --- Sessions ---
$sessionStatus = session_status();
if ($sessionStatus === PHP_SESSION_DISABLED) {
    $errors[] = "Les sessions PHP sont désactivées. Activez-les dans php.ini.";
} else {
    $ok[] = "Sessions PHP activées ✓";
}

// --- JSON valide ---
foreach ($dataFiles as $f) {
    if (file_exists($f)) {
        $content = file_get_contents($f);
        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $errors[] = basename($f) . " contient du JSON invalide : " . json_last_error_msg();
        } else {
            $ok[] = basename($f) . " — JSON valide ✓";
        }
    }
}

// --- mod_rewrite (optionnel) ---
if (function_exists('apache_get_modules')) {
    if (in_array('mod_rewrite', apache_get_modules())) {
        $ok[] = "mod_rewrite activé ✓";
    } else {
        $warnings[] = "mod_rewrite non activé (non bloquant pour ce projet).";
    }
}

$allGood = empty($errors);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Diagnostic — Calendrier Collaboratif</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #f4f6fb; color: #1a1d2e; padding: 2rem; }
    h1 { font-size: 1.4rem; margin-bottom: 1.5rem; }
    .card { background: #fff; border-radius: 10px; padding: 1.2rem 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 10px rgba(0,0,0,.07); }
    .status { display: inline-block; padding: 4px 12px; border-radius: 99px; font-size: .8rem; font-weight: 700; }
    .ok      { background: #ebfbee; color: #2f9e44; }
    .warn    { background: #fff4e6; color: #e67700; }
    .error   { background: #fff5f5; color: #e03131; }
    ul { list-style: none; padding: 0; }
    li { padding: .35rem 0; font-size: .88rem; border-bottom: 1px solid #f0f2f7; display: flex; align-items: flex-start; gap: .5rem; }
    li:last-child { border-bottom: none; }
    .icon { min-width: 18px; }
    .big-status { font-size: 1.1rem; font-weight: 700; margin-bottom: .5rem; }
    a.btn { display: inline-block; margin-top: 1rem; padding: .5rem 1.2rem; background: #3b5bdb; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: .88rem; }
    .info { font-size: .8rem; color: #888; margin-top: .5rem; }
  </style>
</head>
<body>

<h1>🔍 Diagnostic — Calendrier Collaboratif</h1>

<div class="card">
  <div class="big-status">
    <?php if ($allGood): ?>
      <span class="status ok">✓ Tout est prêt</span> — Vous pouvez utiliser l'application.
    <?php else: ?>
      <span class="status error">✕ Des problèmes ont été détectés</span> — Corrigez les erreurs ci-dessous.
    <?php endif; ?>
  </div>
  <p class="info">PHP <?= $phpVersion ?> · <?= PHP_OS ?></p>
</div>

<?php if (!empty($errors)): ?>
<div class="card">
  <h2 style="font-size:.95rem;color:#e03131;margin-bottom:.75rem">❌ Erreurs (<?= count($errors) ?>)</h2>
  <ul>
    <?php foreach ($errors as $e): ?>
      <li><span class="icon">✕</span><?= htmlspecialchars($e) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if (!empty($warnings)): ?>
<div class="card">
  <h2 style="font-size:.95rem;color:#e67700;margin-bottom:.75rem">⚠️ Avertissements (<?= count($warnings) ?>)</h2>
  <ul>
    <?php foreach ($warnings as $w): ?>
      <li><span class="icon">⚠</span><?= htmlspecialchars($w) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if (!empty($ok)): ?>
<div class="card">
  <h2 style="font-size:.95rem;color:#2f9e44;margin-bottom:.75rem">✅ Vérifications réussies (<?= count($ok) ?>)</h2>
  <ul>
    <?php foreach ($ok as $o): ?>
      <li><span class="icon" style="color:#2f9e44">✓</span><?= htmlspecialchars($o) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<?php if ($allGood): ?>
  <a class="btn" href="index.php">→ Ouvrir le calendrier</a>
<?php endif; ?>

<p class="info" style="margin-top:1.5rem">⚠️ Supprimez ce fichier <strong>check.php</strong> une fois la configuration validée.</p>

</body>
</html>
