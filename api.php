<?php
require_once __DIR__ . '/db.php';
$cfg = require __DIR__ . '/config.php';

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
            json($sth->fetchAll());
        }
        if ($method === 'POST') {
            $d = get_json();
            $sth = db()->prepare('INSERT INTO actions (kid_id, carer_id, title, positive, negative, end_date, stars_value, ongoing, auto_result, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
            $sth->execute([
                $d['kid_id'] ?? null,
                $d['carer_id'] ?? null,
                $d['title'] ?? '',
                $d['positive'] ?? '',
                $d['negative'] ?? '',
                $d['end_date'] ?? null,
                $d['stars_value'] ?? 0,
                !empty($d['ongoing']) ? 1 : 0,
                in_array($d['auto_result'] ?? 'none', ['none','pass','fail']) ? $d['auto_result'] : 'none',
            ]);
            json(['id' => db()->lastInsertId()]);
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
            $d = get_json();
            $sth = db()->prepare('INSERT INTO stars (kid_id, carer_id, value, reason, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$d['kid_id'] ?? null, $d['carer_id'] ?? null, $d['value'] ?? 0, $d['reason'] ?? null]);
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
            $d = get_json();
            $sth = db()->prepare('INSERT INTO chats (action_id, carer_id, message, attachment, created_at) VALUES (?, ?, ?, ?, NOW())');
            $sth->execute([$d['action_id'] ?? null, $d['carer_id'] ?? null, $d['message'] ?? null, $d['attachment'] ?? null]);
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
            if (!in_array($d['status'] ?? '', ['passed','failed'])) json(['error'=>'invalid status']);
            $sth = db()->prepare('UPDATE actions SET status = ?, updated_at = NOW() WHERE id = ?');
            $sth->execute([$d['status'], $d['action_id']]);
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
