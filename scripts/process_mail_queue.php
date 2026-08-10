<?php
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../lib/mailer_queue.php';
$cfg = require __DIR__ . '/../config.php';

$dbh = db();
$sth = $dbh->query("SELECT * FROM email_queue WHERE status = 'pending' ORDER BY created_at ASC LIMIT 50");
$rows = $sth->fetchAll();
foreach($rows as $row){
    $id = $row['id'];
    $to = $row['to_email'];
    $subject = $row['subject'];
    $body = $row['body'];
    $alt = $row['alt_body'];
    $res = send_email_now($to, $subject, $body, $alt);
    if ($res === true){
        $u = $dbh->prepare('UPDATE email_queue SET status = "sent", attempts = attempts + 1, updated_at = NOW() WHERE id = ?');
        $u->execute([$id]);
        echo "Sent: $id to $to\n";
    } else {
        $u = $dbh->prepare('UPDATE email_queue SET attempts = attempts + 1, last_error = ?, updated_at = NOW() WHERE id = ?');
        $u->execute([$res, $id]);
        echo "Failed: $id to $to -> $res\n";
    }
}
