<?php
require_once __DIR__ . '/../db.php';
$cfg = require __DIR__ . '/../config.php';

function enqueue_email($to, $subject, $body, $alt=null, $headers=null){
    $dbh = db();
    $sth = $dbh->prepare('INSERT INTO email_queue (to_email,subject,body,alt_body,headers,attempts,status,created_at) VALUES (?, ?, ?, ?, ?, 0, "pending", NOW())');
    $sth->execute([$to, $subject, $body, $alt, $headers]);
    return $dbh->lastInsertId();
}

function send_email_now($to, $subject, $body, $alt=null){
    global $cfg;
    if (!empty($cfg['smtp']['host']) && class_exists('\PHPMailer\PHPMailer\PHPMailer')){
        try{
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $cfg['smtp']['host'];
            $mail->SMTPAuth = !empty($cfg['smtp']['user']);
            if (!empty($cfg['smtp']['user'])) $mail->Username = $cfg['smtp']['user'];
            if (!empty($cfg['smtp']['pass'])) $mail->Password = $cfg['smtp']['pass'];
            $mail->SMTPSecure = $cfg['smtp']['secure'] ?? 'tls';
            $mail->Port = $cfg['smtp']['port'] ?? 587;
            $mail->setFrom($cfg['smtp']['from_email'] ?? 'no-reply@localhost', $cfg['smtp']['from_name'] ?? 'Consequences');
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->AltBody = $alt ?? strip_tags($body);
            $mail->send();
            return true;
        }catch(Exception $e){
            return $e->getMessage();
        }
    }
    return 'no-smtp-config';
}
