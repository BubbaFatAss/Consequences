<?php require_once __DIR__ . '/db.php'; ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Register</title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/auth.js" defer></script>
</head>
<body>
<main>
  <h1>Register</h1>
  <form id="register-form">
    <input name="name" placeholder="Your name">
    <input name="email" placeholder="Email">
    <input name="password" placeholder="Password" type="password">
    <button>Register</button>
  </form>
  <div id="register-result"></div>
</main>
</body>
</html>
