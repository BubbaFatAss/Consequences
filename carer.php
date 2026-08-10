<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Carer - Consequences</title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/app.js" defer></script>
</head>
<body>
  <main>
    <h1>Carer Dashboard</h1>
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
      <h2>Create Action</h2>
      <form id="create-action">
        <input name="kid_id" placeholder="Kid ID">
        <input name="title" placeholder="Action description">
        <textarea name="positive" placeholder="Positive consequence"></textarea>
        <textarea name="negative" placeholder="Negative consequence"></textarea>
        <input name="end_date" placeholder="End date (YYYY-MM-DD)" />
        <label><input type="checkbox" name="ongoing"> Ongoing</label>
        <label>Auto-close on end date:
          <select name="auto_result">
            <option value="none">None (manual)</option>
            <option value="pass">Auto Pass</option>
            <option value="fail">Auto Fail</option>
          </select>
        </label>
        <input name="stars_value" type="number" placeholder="Stars for passing">
        <div id="levels-block">
          <h3>Consequence Levels</h3>
          <div id="levels-list"></div>
          <button id="add-level" type="button">Add Level</button>
          <p class="muted">Levels are ordered (top = worst/lowest, bottom = best/highest) — you can add multiple.</p>
        </div>
        <button>Create</button>
      </form>
    </section>
    <section>
      <h2>Actions</h2>
      <ul id="actions-list"></ul>
    </section>
  </main>
</body>
</html>
