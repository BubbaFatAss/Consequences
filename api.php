<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';

// use PHP session for carer auth
if (session_status() === PHP_SESSION_NONE) session_start();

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

if (count($segments) === 0) {
    echo "Consequences API";
    exit;
}

// endpoints: /api/kids, /api/kid_token, /api/actions, /api/upload
if ($segments[0] === 'api') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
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
            $data = get_json();
            $sth = db()->prepare('INSERT INTO kids (name, token, created_at) VALUES (?, ?, NOW())');
            $token = bin2hex(random_bytes(8));
            $sth->execute([$data['name'] ?? 'Kid', $token]);
            json(['id' => db()->lastInsertId(), 'token' => $token]);
        }
    }

    if ($resource === 'auth') {
        $act = $segments[2] ?? '';
        if ($act === 'register' && $method === 'POST') {
            $d = get_json();
            if (empty($d['email']) || empty($d['password'])) json(['error'=>'email and password required']);
            // check exists
            $sth = db()->prepare('SELECT id FROM carers WHERE email = ?');
            $sth->execute([$d['email']]);
            if ($sth->fetch()) json(['error'=>'email exists']);
            $hash = password_hash($d['password'], PASSWORD_DEFAULT);
            $ins = db()->prepare('INSERT INTO carers (name,email,password_hash,is_primary,created_at) VALUES (?, ?, ?, ?, NOW())');
            $ins->execute([$d['name'] ?? '', $d['email'], $hash, !empty($d['is_primary'])?1:0]);
            $id = db()->lastInsertId();
            $_SESSION['carer_id'] = $id;
            json(['id'=>$id,'email'=>$d['email']]);
        }

        if ($act === 'login' && $method === 'POST') {
            $d = get_json();
            if (empty($d['email']) || empty($d['password'])) json(['error'=>'email and password required']);
            $sth = db()->prepare('SELECT id,name,email,password_hash,is_primary FROM carers WHERE email = ?');
            $sth->execute([$d['email']]);
            $carer = $sth->fetch();
            if (!$carer || empty($carer['password_hash']) || !password_verify($d['password'], $carer['password_hash'])){
                json(['error'=>'invalid credentials']);
            }
            // login
            $_SESSION['carer_id'] = $carer['id'];
            json(['id'=>$carer['id'],'name'=>$carer['name'],'email'=>$carer['email'],'is_primary'=>$carer['is_primary']]);
        }

        if ($act === 'logout' && $method === 'POST') {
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
            json(['carer'=>$carer]);
        }
        
        if ($act === 'request_reset' && $method === 'POST'){
            $d = get_json();
            if (empty($d['email'])) json(['error'=>'email required']);
            $sth = db()->prepare('SELECT id FROM carers WHERE email = ?');
            $sth->execute([$d['email']]);
            $c = $sth->fetch();
            if (!$c) json(['ok'=>1]); // don't reveal existence
            $token = bin2hex(random_bytes(24));
            $expires = (new DateTime('+1 hour'))->format('Y-m-d H:i:s');
            $ins = db()->prepare('INSERT INTO password_resets (carer_id,token,expires_at,created_at) VALUES (?, ?, ?, NOW())');
            $ins->execute([$c['id'],$token,$expires]);
            // In production send email with reset link; return token here for testing
            $url = $cfg['base_url'] . '/reset.php?t=' . $token;
            json(['ok'=>1,'reset_url'=>$url,'token'=>$token]);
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
        $sth = db()->prepare('SELECT id,name FROM kids WHERE token = ?');
        $sth->execute([$data['token'] ?? '']);
        $kid = $sth->fetch();
        if (!$kid) { json(['error' => 'invalid token']); }
        // extend cookie via response (front-end will save token)
        json($kid);
    }

    if ($resource === 'actions') {
        if ($method === 'GET') {
            $kid_id = $_GET['kid_id'] ?? null;
            $q = 'SELECT * FROM actions' . ($kid_id ? ' WHERE kid_id = ' . ((int)$kid_id) : '');
            $sth = db()->query($q);
            $actions = $sth->fetchAll();
            // fetch levels for each action
            foreach($actions as &$a){
                $ls = db()->prepare('SELECT id,label,delta_stars,description,position FROM action_levels WHERE action_id = ? ORDER BY position ASC');
                $ls->execute([$a['id']]);
                $a['levels'] = $ls->fetchAll();
            }
            json($actions);
        }
        if ($method === 'POST') {
            if (!$current_carer) json(['error'=>'unauthenticated']);
            $d = get_json();
            $sth = db()->prepare('INSERT INTO actions (kid_id, carer_id, title, positive, negative, end_date, stars_value, ongoing, auto_result, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $sth->execute([
                $d['kid_id'] ?? null,
                $current_carer,
                $d['title'] ?? '',
                $d['positive'] ?? '',
                $d['negative'] ?? '',
                $d['end_date'] ?? null,
                $d['stars_value'] ?? 0,
                !empty($d['ongoing']) ? 1 : 0,
                in_array($d['auto_result'] ?? 'none', ['none','pass','fail']) ? $d['auto_result'] : 'none',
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
            $d = get_json();
            $sth = db()->prepare('INSERT INTO carers (name,email,is_primary,created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$d['name'] ?? '', $d['email'] ?? null, !empty($d['is_primary'])?1:0]);
            json(['id'=>db()->lastInsertId()]);
        }
    }

    if ($resource === 'invites') {
        if ($method === 'POST') {
            $d = get_json();
            $token = bin2hex(random_bytes(10));
            $sth = db()->prepare('INSERT INTO invites (kid_id, carer_email, token, created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$d['kid_id'] ?? null, $d['carer_email'] ?? null, $token]);
            // In production send email with PHPMailer; here return token and URL
            $url = $cfg['base_url'] . '/carer.php?invite=' . $token;
            json(['token'=>$token,'url'=>$url]);
        }
    }

    if ($resource === 'stars') {
        if ($method === 'POST') {
            if (!$current_carer) json(['error'=>'unauthenticated']);
            $d = get_json();
            $sth = db()->prepare('INSERT INTO stars (kid_id, carer_id, value, reason, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$d['kid_id'] ?? null, $current_carer, $d['value'] ?? 0, $d['reason'] ?? null]);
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
            if (!$current_carer) json(['error'=>'unauthenticated']);
            $d = get_json();
            $sth = db()->prepare('INSERT INTO chats (action_id, carer_id, message, attachment, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$d['action_id'] ?? null, $current_carer, $d['message'] ?? null, $d['attachment'] ?? null]);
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
            $sth = db()->prepare('INSERT INTO action_feedback (action_id, kid_id, feedback, created_at) VALUES (?, ?, ?, NOW())');
            $sth->execute([$d['action_id'] ?? null, $d['kid_id'] ?? null, $d['feedback'] ?? null]);
            json(['id'=>db()->lastInsertId()]);
        }
    }

    if ($resource === 'mark') {
        // POST { action_id, status } status=passed|failed
        if ($method === 'POST') {
            $d = get_json();
            $status = $d['status'] ?? '';
            if (!in_array($status, ['passed','failed'])) json(['error'=>'invalid status']);
            $action_id = $d['action_id'] ?? null;
            $kid_id = $d['kid_id'] ?? null;
            // update action status
            $sth = db()->prepare('UPDATE actions SET status = ?, updated_at = NOW() WHERE id = ?');
            $sth->execute([$status, $action_id]);

            // if a level was provided and it's a pass, apply delta_stars
            if ($status === 'passed' && !empty($d['level_id'])){
                $lvl = db()->prepare('SELECT id,label,delta_stars FROM action_levels WHERE id = ? AND action_id = ?');
                $lvl->execute([$d['level_id'], $action_id]);
                $l = $lvl->fetch();
                if ($l){
                    // insert stars record if delta is non-zero
                    $delta = (int)$l['delta_stars'];
                    if ($delta !== 0 && $kid_id){
                        $ins = db()->prepare('INSERT INTO stars (kid_id, carer_id, value, reason, created_at) VALUES (?, ?, ?, ?, NOW())');
                        $reason = 'Applied level: ' . $l['label'];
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
            if (empty($_FILES['file'])) json(['error' => 'no file']);
            $up = $_FILES['file'];
            $ext = pathinfo($up['name'], PATHINFO_EXTENSION);
            $name = bin2hex(random_bytes(8)) . '.' . $ext;
            $dest = $cfg['upload_dir'] . DIRECTORY_SEPARATOR . $name;
            if (!move_uploaded_file($up['tmp_name'], $dest)) json(['error' => 'upload failed']);
            json(['url' => $cfg['base_url'] . '/uploads/' . $name]);
        }
    }

    http_response_code(404);
    json(['error' => 'unknown endpoint']);
}

http_response_code(404);
echo "Not found";
