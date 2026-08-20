<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';
// try to load composer autoload for PHPMailer if present
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// configure session cookie params from config before starting session
$cookie_opts = $cfg['cookie'] ?? [];
$secure = !empty($cookie_opts['secure']);
$httponly = array_key_exists('httponly', $cookie_opts) ? (bool)$cookie_opts['httponly'] : true;
$samesite = $cookie_opts['samesite'] ?? 'Lax';
$lifetime = $cookie_opts['lifetime'] ?? 0;
// PHP < 7.3 use session_set_cookie_params with separate params; use array where supported
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params(['lifetime'=>$lifetime,'path'=>'/','domain'=>'','secure'=>$secure,'httponly'=>$httponly,'samesite'=>$samesite]);
} else {
    session_set_cookie_params($lifetime,'/');
}
// use PHP session for carer auth
if (session_status() === PHP_SESSION_NONE) session_start();
// ensure a CSRF token exists for this session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

// ---------- Auth & sanitization helpers ----------
function require_auth(){
    if (empty($_SESSION['carer_id'])){
        http_response_code(401);
        json(['error'=>'unauthenticated']);
    }
}

function get_current_carer(){
    static $carer = null;
    if ($carer) return $carer;
    if (empty($_SESSION['carer_id'])) return null;
    $sth = db()->prepare('SELECT id,name,email,is_primary FROM carers WHERE id = ?');
    $sth->execute([$_SESSION['carer_id']]);
    $carer = $sth->fetch();
    return $carer ?: null;
}

function sanitize_str($s, $max = 1024){
    $s = trim((string)($s ?? ''));
    if ($max) $s = mb_substr($s, 0, $max);
    return $s;
}

function validate_email($email){
    $email = filter_var(trim((string)$email), FILTER_SANITIZE_EMAIL);
    return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : false;
}

function validate_int($v, $default = null){
    if ($v === null) return $default;
    if (is_int($v)) return $v;
    if (is_string($v) && preg_match('/^-?\d+$/', $v)) return (int)$v;
    return $default;
}

function mime_to_ext($mime){
    $map = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];
    return $map[$mime] ?? null;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$base = parse_url($cfg['base_url'], PHP_URL_PATH) ?: '/';
// remove base prefix if present
if (strpos($path, $base) === 0) {
    $path = substr($path, strlen($base));
}

// simple router
$segments = array_values(array_filter(explode('/', $path)));

// tiny auth: in a real app use sessions and hashed passwords; here we use passed `carer_id` for simplicity
function get_json() { return json_decode(file_get_contents('php://input'), true) ?: []; }

// simple CSRF validator: checks X-CSRF-Token header or csrf_token in JSON body
function require_csrf(){
    if (empty($_SESSION['csrf_token'])){
        http_response_code(403);
        json(['error'=>'no_csrf']);
        exit;
    }
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $body = get_json();
    $token = $header ?: ($body['csrf_token'] ?? null);
    if (empty($token) || !hash_equals($_SESSION['csrf_token'], $token)){
        http_response_code(403);
        json(['error'=>'invalid_csrf']);
        exit;
    }
}

// check whether the current session carer is primary
function current_carer_is_primary(){
    $id = $_SESSION['carer_id'] ?? null;
    if (!$id) return false;
    $sth = db()->prepare('SELECT is_primary FROM carers WHERE id = ?');
    $sth->execute([$id]);
    $r = $sth->fetch();
    return !empty($r['is_primary']);
}

if (count($segments) === 0) {
    echo "Consequences API";
    exit;
}

// endpoints: /api/kids, /api/kid_token, /api/actions, /api/upload
if ($segments[0] === 'api') {
    // CORS: allow only configured origins if present, otherwise allow all
    $allowed = $cfg['allowed_origins'] ?? [];
    if (is_array($allowed) && count($allowed) > 0) {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        if (in_array($origin, $allowed)) header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        header('Access-Control-Allow-Origin: *');
    }
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token');
    if ($method === 'OPTIONS') exit;

    // current authenticated carer (from session)
    $current_carer = $_SESSION['carer_id'] ?? null;

    $resource = $segments[1] ?? '';
    if ($resource === 'kids') {
        if ($method === 'GET') {
            $sth = db()->query('SELECT * FROM kids');
            json($sth->fetchAll());
        }
        if ($method === 'POST') {
            require_auth();
            $carer = get_current_carer();
            if (empty($carer['is_primary'])) json(['error'=>'forbidden','message'=>'primary carer required']);
            require_csrf();
            $data = get_json();
            $name = sanitize_str($data['name'] ?? 'Kid', 128);
            $sth = db()->prepare('INSERT INTO kids (name, token, created_at) VALUES (?, ?, NOW())');
            $token = bin2hex(random_bytes(8));
            $sth->execute([$name, $token]);
            json(['id' => db()->lastInsertId(), 'token' => $token]);
        }
    }

    if ($resource === 'auth') {
        $act = $segments[2] ?? '';
        if ($act === 'register' && $method === 'POST') {
            $d = get_json();
            $email = validate_email($d['email'] ?? '');
            if (!$email || empty($d['password'])) json(['error'=>'email and password required']);
            // check exists
            $sth = db()->prepare('SELECT id FROM carers WHERE email = ?');
            $sth->execute([$email]);
            if ($sth->fetch()) json(['error'=>'email exists']);
            $hash = password_hash($d['password'], PASSWORD_DEFAULT);
            $name = sanitize_str($d['name'] ?? '', 128);
            $ins = db()->prepare('INSERT INTO carers (name,email,password_hash,is_primary,created_at) VALUES (?, ?, ?, ?, NOW())');
            $ins->execute([$name, $email, $hash, !empty($d['is_primary'])?1:0]);
            $id = db()->lastInsertId();
            $_SESSION['carer_id'] = $id;
            json(['id'=>$id,'email'=>$email]);
        }

        if ($act === 'login' && $method === 'POST') {
            $d = get_json();
            $email = validate_email($d['email'] ?? '');
            if (!$email || empty($d['password'])) json(['error'=>'email and password required']);
            $sth = db()->prepare('SELECT id,name,email,password_hash,is_primary FROM carers WHERE email = ?');
            $sth->execute([$email]);
            $carer = $sth->fetch();
            if (!$carer || empty($carer['password_hash']) || !password_verify($d['password'], $carer['password_hash'])){
                json(['error'=>'invalid credentials']);
            }
            // login: regenerate session id to prevent fixation
            session_regenerate_id(true);
            $_SESSION['carer_id'] = $carer['id'];
            json(['id'=>$carer['id'],'name'=>$carer['name'],'email'=>$carer['email'],'is_primary'=>$carer['is_primary']]);
        }

        if ($act === 'logout' && $method === 'POST') {
            require_csrf();
            // clear session
            $_SESSION = [];
            if (ini_get('session.use_cookies')){
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            json(['ok'=>1]);
        }

        if ($act === 'whoami' && $method === 'GET'){
            $id = $_SESSION['carer_id'] ?? null;
            if (!$id) json(['carer'=>null]);
            $sth = db()->prepare('SELECT id,name,email,is_primary FROM carers WHERE id = ?');
            $sth->execute([$id]);
            $carer = $sth->fetch();
            json(['carer'=>$carer,'csrf_token'=>$_SESSION['csrf_token']]);
        }
        
        if ($act === 'request_reset' && $method === 'POST'){
            $d = get_json();
            $email = validate_email($d['email'] ?? '');
            if (!$email) json(['error'=>'email required']);
            $sth = db()->prepare('SELECT id FROM carers WHERE email = ?');
            $sth->execute([$email]);
            $c = $sth->fetch();
            if (!$c) json(['ok'=>1]); // don't reveal existence
            $token = bin2hex(random_bytes(24));
            $expires = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');
            $ins = db()->prepare('INSERT INTO password_resets (carer_id,token,expires_at,created_at) VALUES (?, ?, ?, NOW())');
            $ins->execute([$c['id'],$token,$expires]);
            $url = $cfg['base_url'] . '/reset.php?t=' . $token;

            // Enqueue reset email for background processing
            require_once __DIR__ . '/lib/mailer_queue.php';
            $subject = 'Password reset for Consequences';
            $body = "<p>Hello,</p><p>Use the link below to reset your password (valid for 1 hour):</p><p><a href=\"{$url}\">Reset password</a></p>";
            $alt = "Reset your password: {$url}";
            $eid = enqueue_email($d['email'], $subject, $body, $alt, null);
            $ret = ['ok'=>1,'queued'=> (bool)$eid];
            if (!empty($cfg['debug']['return_reset_token'])){ $ret['reset_url'] = $url; $ret['token'] = $token; }
            json($ret);
        }

        if ($act === 'reset' && $method === 'POST'){
            $d = get_json();
            if (empty($d['token']) || empty($d['password'])) json(['error'=>'token and password required']);
            $sth = db()->prepare('SELECT id,carer_id,expires_at,used FROM password_resets WHERE token = ?');
            $sth->execute([$d['token']]);
            $row = $sth->fetch();
            if (!$row) json(['error'=>'invalid token']);
            if ($row['used']) json(['error'=>'token used']);
            if (new DateTime($row['expires_at']) < new DateTime()) json(['error'=>'token expired']);
            $hash = password_hash($d['password'], PASSWORD_DEFAULT);
            $u = db()->prepare('UPDATE carers SET password_hash = ? WHERE id = ?');
            $u->execute([$hash, $row['carer_id']]);
            $m = db()->prepare('UPDATE password_resets SET used = 1 WHERE id = ?');
            $m->execute([$row['id']]);
            json(['ok'=>1]);
        }
    }

    if ($resource === 'kid_token') {
        // POST { token }
        $data = get_json();
        $token = sanitize_str($data['token'] ?? '', 64);
        $sth = db()->prepare('SELECT id,name FROM kids WHERE token = ?');
        $sth->execute([$token]);
        $kid = $sth->fetch();
        if (!$kid) { json(['error' => 'invalid token']); }
        // extend cookie via response (front-end will save token)
        json($kid);
    }

    if ($resource === 'actions') {
        if ($method === 'GET') {
            $kid_id = validate_int($_GET['kid_id'] ?? null);
            if ($kid_id){
                $sth = db()->prepare('SELECT * FROM actions WHERE kid_id = ?');
                $sth->execute([$kid_id]);
                $actions = $sth->fetchAll();
            } else {
                $sth = db()->query('SELECT * FROM actions');
                $actions = $sth->fetchAll();
            }
            // fetch levels for each action
            foreach($actions as &$a){
                $ls = db()->prepare('SELECT id,label,delta_stars,description,position FROM action_levels WHERE action_id = ? ORDER BY position ASC');
                $ls->execute([$a['id']]);
                $a['levels'] = $ls->fetchAll();
            }
            json($actions);
        }
        if ($method === 'POST') {
            require_auth();
            $carer = get_current_carer();
            if (empty($carer['is_primary'])) json(['error'=>'forbidden','message'=>'primary carer required']);
            require_csrf();
            $d = get_json();
            $kid_id = validate_int($d['kid_id'] ?? null);
            $title = sanitize_str($d['title'] ?? '', 255);
            $positive = sanitize_str($d['positive'] ?? '', 1024);
            $negative = sanitize_str($d['negative'] ?? '', 1024);
            $end_date = sanitize_str($d['end_date'] ?? null, 64) ?: null;
            $stars_value = validate_int($d['stars_value'] ?? 0, 0);
            $ongoing = !empty($d['ongoing']) ? 1 : 0;
            $auto_result = in_array($d['auto_result'] ?? 'none', ['none','pass','fail']) ? $d['auto_result'] : 'none';
            $sth = db()->prepare('INSERT INTO actions (kid_id, carer_id, title, positive, negative, end_date, stars_value, ongoing, auto_result, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $sth->execute([
                $kid_id,
                $carer['id'],
                $title,
                $positive,
                $negative,
                $end_date,
                $stars_value,
                $ongoing,
                $auto_result,
            ]);
            $action_id = db()->lastInsertId();
            // insert levels if provided
            if (!empty($d['levels']) && is_array($d['levels'])){
                $pos = 0;
                $ins = db()->prepare('INSERT INTO action_levels (action_id,label,delta_stars,description,position,created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                foreach($d['levels'] as $lvl){
                    $ins->execute([$action_id, $lvl['label'] ?? '', $lvl['delta_stars'] ?? 0, $lvl['description'] ?? null, $pos++]);
                }
            }
            json(['id' => $action_id]);
        }
    }

    if ($resource === 'carers') {
        if ($method === 'GET') {
            $sth = db()->query('SELECT * FROM carers');
            json($sth->fetchAll());
        }
        if ($method === 'POST') {
            require_auth();
            $carer = get_current_carer();
            if (empty($carer['is_primary'])) json(['error'=>'forbidden','message'=>'primary carer required']);
            require_csrf();
            $d = get_json();
            $name = sanitize_str($d['name'] ?? '', 128);
            $email = validate_email($d['email'] ?? '');
            if (!$email) json(['error'=>'invalid email']);
            $sth = db()->prepare('INSERT INTO carers (name,email,is_primary,created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$name, $email, !empty($d['is_primary'])?1:0]);
            json(['id'=>db()->lastInsertId()]);
        }
    }

    if ($resource === 'invites') {
        if ($method === 'POST') {
            require_auth();
            require_csrf();
            $d = get_json();
            $kid_id = validate_int($d['kid_id'] ?? null);
            $email = validate_email($d['carer_email'] ?? '');
            if (!$email) json(['error'=>'invalid email']);
            $token = bin2hex(random_bytes(10));
            $sth = db()->prepare('INSERT INTO invites (kid_id, carer_email, token, created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$kid_id, $email, $token]);
            $url = rtrim($cfg['base_url'],'/') . '/carer.php?invite=' . $token;
            require_once __DIR__ . '/lib/mailer_queue.php';
            $subject = 'You are invited to Consequences';
            $body = "<p>You have been invited to join the Consequences app. Click the link to accept:</p><p><a href=\"{$url}\">Accept invite</a></p>";
            $alt = "Accept invite: {$url}";
            $eid = enqueue_email($email, $subject, $body, $alt, null);
            json(['ok'=>1,'queued'=> (bool)$eid]);
        }
    }

    if ($resource === 'stars') {
        if ($method === 'POST') {
            require_auth();
            require_csrf();
            $d = get_json();
            $kid_id = validate_int($d['kid_id'] ?? null);
            $value = validate_int($d['value'] ?? 0, 0);
            $reason = sanitize_str($d['reason'] ?? '', 512);
            $sth = db()->prepare('INSERT INTO stars (kid_id, carer_id, value, reason, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$kid_id, $_SESSION['carer_id'] ?? null, $value, $reason]);
            json(['id'=>db()->lastInsertId()]);
        }
        if ($method === 'GET') {
            $kid_id = $_GET['kid_id'] ?? null;
            if (!$kid_id) json(['error'=>'kid_id required']);
            $sth = db()->prepare('SELECT SUM(value) as total FROM stars WHERE kid_id = ?');
            $sth->execute([$kid_id]);
            json($sth->fetch());
        }
    }

    if ($resource === 'chats') {
        if ($method === 'POST') {
            require_auth();
            require_csrf();
            $d = get_json();
            $action_id = validate_int($d['action_id'] ?? null);
            $message = sanitize_str($d['message'] ?? '', 2000);
            $attachment = sanitize_str($d['attachment'] ?? null, 255);
            $sth = db()->prepare('INSERT INTO chats (action_id, carer_id, message, attachment, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$action_id, $_SESSION['carer_id'] ?? null, $message, $attachment]);
            json(['id'=>db()->lastInsertId()]);
        }
        if ($method === 'GET') {
            $action_id = $_GET['action_id'] ?? null;
            if (!$action_id) json(['error'=>'action_id required']);
            $sth = db()->prepare('SELECT * FROM chats WHERE action_id = ? ORDER BY created_at ASC');
            $sth->execute([$action_id]);
            json($sth->fetchAll());
        }
    }

    if ($resource === 'feedback') {
        if ($method === 'POST') {
            $d = get_json();
            $action_id = validate_int($d['action_id'] ?? null);
            $kid_id = validate_int($d['kid_id'] ?? null);
            $feedback = sanitize_str($d['feedback'] ?? '', 2000);
            $sth = db()->prepare('INSERT INTO action_feedback (action_id, kid_id, feedback, created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$action_id, $kid_id, $feedback]);
            json(['id'=>db()->lastInsertId()]);
        }
    }

    if ($resource === 'mark') {
        // POST { action_id, status } status=passed|failed
        if ($method === 'POST') {
            $d = get_json();
            $status = sanitize_str($d['status'] ?? '', 16);
            if (!in_array($status, ['passed','failed'])) json(['error'=>'invalid status']);
            $action_id = validate_int($d['action_id'] ?? null);
            $kid_id = validate_int($d['kid_id'] ?? null);
            // update action status
            $sth = db()->prepare('UPDATE actions SET status = ?, updated_at = NOW() WHERE id = ?');
            $sth->execute([$status, $action_id]);

            // if a level was provided and it's a pass, apply delta_stars
            if ($status === 'passed' && !empty($d['level_id'])){
                $level_id = validate_int($d['level_id'] ?? null);
                $lvl = db()->prepare('SELECT id,label,delta_stars FROM action_levels WHERE id = ? AND action_id = ?');
                $lvl->execute([$level_id, $action_id]);
                $l = $lvl->fetch();
                if ($l){
                    // insert stars record if delta is non-zero
                    $delta = (int)$l['delta_stars'];
                    if ($delta !== 0 && $kid_id){
                        $ins = db()->prepare('INSERT INTO stars (kid_id, carer_id, value, reason, created_at) VALUES (?, ?, ?, ?, NOW())');
                        $reason = 'Applied level: ' . sanitize_str($l['label'], 255);
                        // carer_id unknown here; allow null
                        $ins->execute([$kid_id, null, $delta, $reason]);
                    }
                }
            }

            // record feedback row for kid if provided
            if ($kid_id){
                $fb = db()->prepare('INSERT INTO action_feedback (action_id,kid_id,feedback,created_at) VALUES (?, ?, ?, NOW())');
                $fb->execute([$action_id, $kid_id, $status === 'passed' ? 'pass' : 'fail']);
            }

            json(['ok'=>1]);
        }
    }

    if ($resource === 'upload') {
        if ($method === 'POST') {
            require_auth();
            require_csrf();
            if (empty($_FILES['file'])) json(['error' => 'no file']);
            $up = $_FILES['file'];
            // enforce max size
            $max = $cfg['upload']['max_size'] ?? (5 * 1024 * 1024);
            if ($up['size'] > $max) json(['error'=>'file too large']);
            // verify mime type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($up['tmp_name']);
            $allowed = $cfg['upload']['allowed_types'] ?? ['image/jpeg','image/png','image/gif'];
            if (!in_array($mime, $allowed)) json(['error'=>'invalid file type']);
            $ext = mime_to_ext($mime) ?? pathinfo($up['name'], PATHINFO_EXTENSION);
            $name = bin2hex(random_bytes(8)) . '.' . $ext;
            // store outside webroot in storage/uploads
            $storage = __DIR__ . '/storage/uploads';
            if (!is_dir($storage)) mkdir($storage, 0755, true);
            $dest = $storage . DIRECTORY_SEPARATOR . $name;
            if (!move_uploaded_file($up['tmp_name'], $dest)) json(['error' => 'upload failed']);
            @chmod($dest, 0644);
            // generate signed URL to download.php
            $expires = time() + 60*60*24; // 24 hours
            $secret = $cfg['secret_key'] ?? null;
            if (!$secret) json(['error'=>'server_not_configured']);
            $sig = hash_hmac('sha256', $name . '|' . $expires, $secret);
            $download = rtrim($cfg['base_url'],'/') . '/download.php?file=' . urlencode($name) . '&expires=' . $expires . '&sig=' . $sig;
            json(['url' => $download]);
        }
    }

    http_response_code(404);
    json(['error' => 'unknown endpoint']);
}

http_response_code(404);
echo "Not found";
