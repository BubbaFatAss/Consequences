<?php
// Simple landing - link to admin, carer, kid
$show_installer = false;
if (!file_exists(__DIR__ . '/config.php')) {
    $show_installer = true;
} else {
    $cfg = @include __DIR__ . '/config.php';
    if (empty($cfg['secret_key']) || $cfg['secret_key'] === 'please-change-me-to-a-random-string') $show_installer = true;
}
?><!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Consequences</title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <main class="center">
    <h1>Consequences</h1>
    <?php if ($show_installer): ?>
      <p style="color:darkred"><a href="install.php">Run first-time installer</a></p>
    <?php endif; ?>
    <p><a href="admin.php">Primary Carer (Admin)</a></p>
    <p><a href="carer.php">Carer</a></p>
    <p><a href="kid.php">Kid / Child view</a></p>
  </main>
</body>
</html>
