<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';
// Minimal admin UI
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Primary Carer - Consequences</title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
  <main>
    <h1>Primary Carer</h1>
    <section id="auth-area">
      <h2>Account</h2>
      <div id="whoami"></div>
      <form id="login-form">
        <input name="email" placeholder="Email">
        <input name="password" placeholder="Password" type="password">
        <button>Login</button>
      </form>
    </section>
    <section>
      <h2>Add Kid</h2>
      <form id="add-kid">
        <input name="name" placeholder="Child name">
        <button>Add</button>
      </form>
      <div id="kid-result"></div>
    </section>

    <section>
      <h2>Kids</h2>
      <ul id="kids-list"></ul>
    </section>

    <section>
      <h2>Invite Link / QR</h2>
      <p>Invite URL (kid token created when you add a kid). You can show this as a shortened URL or QR for tablets.</p>
      <div id="invite-area"></div>
    </section>

  </main>
</body>
</html>
