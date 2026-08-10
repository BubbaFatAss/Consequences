<?php $t = $_GET['t'] ?? ''; ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Reset password</title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/auth.js" defer></script>
</head>
<body>
<main>
  <h1>Reset Password</h1>
  <form id="reset-form">
    <input name="token" placeholder="Token" value="<?= htmlentities($t) ?>">
    <input name="password" placeholder="New password" type="password">
    <button>Set password</button>
  </form>
  <div id="reset-result"></div>
</main>
</body>
</html>
