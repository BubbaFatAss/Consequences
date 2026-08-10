<?php
// Serve uploads with signed URL: download.php?file=NAME&expires=TIMESTAMP&sig=HMAC
$cfg = require __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

$file = $_GET['file'] ?? null;
$expires = $_GET['expires'] ?? 0;
$sig = $_GET['sig'] ?? '';
if (!$file || !$sig) { http_response_code(400); echo 'Bad request'; exit; }
if ($expires < time()){ http_response_code(403); echo 'Link expired'; exit; }
$key = $cfg['secret_key'] ?? null;
if (!$key){ http_response_code(500); echo 'Not configured'; exit; }
$expected = hash_hmac('sha256', $file . '|' . $expires, $key);
if (!hash_equals($expected, $sig)){ http_response_code(403); echo 'Invalid signature'; exit; }
$path = __DIR__ . '/storage/uploads/' . basename($file);
if (!file_exists($path)){ http_response_code(404); echo 'Not found'; exit; }
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $path);
header('Content-Type: ' . $mime);
header('Content-Disposition: inline; filename="' . basename($file) . '"');
readfile($path);
