<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kid View - Consequences</title>
  <link rel="stylesheet" href="assets/styles.css">
  <script src="assets/kid.js" defer></script>
</head>
<body>
  <main class="kid">
    <h1 id="kid-name">Welcome!</h1>
    <div id="login-area">
      <p>Enter your secret code or scan the QR shown by your parent.</p>
      <input id="token-input" placeholder="Secret code">
      <button id="token-login">Login</button>
    </div>

    <section id="kid-dashboard" style="display:none;">
      <div id="stars">Stars: <span id="star-count">0</span></div>
      <ul id="kid-actions"></ul>
    </section>
    
      <!-- simple modal for choosing level when marking passed -->
      <div id="level-modal" class="modal" style="display:none;">
        <div class="modal-content">
          <h3 id="modal-action-title">Choose how well you did</h3>
          <div id="modal-levels"></div>
          <div class="modal-buttons">
            <button id="modal-cancel">Cancel</button>
          </div>
        </div>
      </div>
    
      <div id="celebrate" class="celebrate" style="display:none;">
        <div class="confetti">🎉</div>
        <div id="celebrate-text"></div>
      </div>
  </main>
</body>
</html>
